<?php

declare(strict_types=1);

namespace Modules\Access\Application\Security;

use DateTimeImmutable;
use Illuminate\Cache\RateLimiter;
use Illuminate\Database\Connection;
use Modules\Access\Application\Settings\StaffSecuritySettings;
use Modules\Access\Domain\Exception\CodeRequestTooSoon;
use Modules\Access\Domain\Exception\InvalidAccessAttribute;
use Modules\Access\Domain\Exception\InvalidCode;
use Modules\Access\Domain\Model\PhoneCode;
use Modules\Access\Domain\Repository\StaffTokenRepository;
use Modules\Access\Domain\ValueObject\Language;
use Modules\Access\Domain\ValueObject\PhoneCodePurpose;
use Modules\Access\Domain\ValueObject\PhoneNumber;
use Modules\Access\Public\Contracts\SecurityMessages;
use Throwable;

/**
 * Verifying a staff phone by SMS code (spec §1.3, §4.2): a code of the set length, valid for the set
 * minutes; a new one no sooner than the resend interval, and at most so many an hour per number;
 * after the set wrong tries the code is dead. A new request replaces the previous code. No code goes to
 * a number whose country is not on the SMS countries list (amendment 90).
 */
final readonly class PhoneVerification
{
    public function __construct(
        private StaffTokenRepository $tokens,
        private Codes $codes,
        private StaffSecuritySettings $settings,
        private SecurityMessages $messages,
        private RateLimiter $limiter,
        private Connection $db,
        private ServedPhones $phones,
    ) {}

    /**
     * Call inside the transaction of the change: the SMS leaves only once it commits.
     *
     * @throws CodeRequestTooSoon|InvalidAccessAttribute
     */
    public function send(string $staffId, PhoneNumber $phone, PhoneCodePurpose $purpose, Language $language, DateTimeImmutable $now): void
    {
        // Before anything is counted: a refused number uses none of the limits.
        $this->phones->require($phone);

        $previous = $this->tokens->phoneCode($staffId, $purpose);
        $wait = $previous === null ? 0 : $previous->sentAt->getTimestamp() + $this->settings->codeResendSeconds() - $now->getTimestamp();

        if ($wait > 0) {
            throw new CodeRequestTooSoon($wait);
        }

        $hourly = 'access:staff-sms:'.hash('sha256', $phone->value);

        if ($this->limiter->tooManyAttempts($hourly, $this->settings->codesPerHour())) {
            throw new CodeRequestTooSoon($this->limiter->availableIn($hourly));
        }

        $this->limiter->hit($hourly, 3600);

        $code = $this->codes->generate($this->settings->codeLength());
        $this->tokens->putPhoneCode(new PhoneCode(
            $staffId,
            $purpose,
            $phone,
            $this->codes->hash($staffId, $code),
            0,
            $now->modify('+'.$this->settings->codeMinutes().' minutes'),
            $now,
        ));

        // The code never enters an event or a queued job (spec §2.3). A sign-in code comes with its
        // own warning that the password was used (amendment 34).
        // One that could not be sent is removed, so asking again is not refused as too soon; the hour's count keeps the
        // try (amendment 101).
        $this->db->afterCommit(function () use ($staffId, $purpose, $phone, $language, $code): void {
            try {
                $purpose === PhoneCodePurpose::SignIn
                    ? $this->messages->staffSignInCode($phone->value, $language->value, $code)
                    : $this->messages->phoneCode($phone->value, $language->value, $code);
            } catch (Throwable $failed) {
                $this->tokens->deletePhoneCode($staffId, $purpose);

                throw $failed;
            }
        });
    }

    /**
     * The verified phone, with the code used up; or the failure, with a wrong try already counted.
     * The failure is returned, not thrown, so the caller can commit the count before throwing it:
     * a rolled-back count would let a code be guessed without limit.
     */
    public function check(string $staffId, PhoneCodePurpose $purpose, string $code, DateTimeImmutable $now): PhoneNumber|InvalidCode
    {
        $stored = $this->tokens->phoneCode($staffId, $purpose);

        if ($stored === null || $stored->purpose !== $purpose || $stored->isExpired($now) || $stored->attempts >= $this->settings->codeAttempts()) {
            return new InvalidCode(requestNewCode: true);
        }

        if (! $this->codes->matches($staffId, $code, $stored->codeHash)) {
            $this->tokens->countFailedAttempt($staffId, $purpose);

            return new InvalidCode(requestNewCode: $stored->attempts + 1 >= $this->settings->codeAttempts());
        }

        $this->tokens->deletePhoneCode($staffId, $purpose);

        return $stored->phone;
    }
}
