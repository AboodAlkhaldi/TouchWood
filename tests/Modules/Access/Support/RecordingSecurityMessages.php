<?php

declare(strict_types=1);

namespace Tests\Modules\Access\Support;

use DateTimeImmutable;
use LogicException;
use Modules\Access\Public\Contracts\SecurityMessages;
use Modules\Access\Public\Dto\CustomerDto;
use Modules\Access\Public\Dto\StaffDto;
use Modules\Ops\Domain\Exception\CodesUnavailable;
use RuntimeException;

/**
 * Keeps every security message instead of sending it, so a test can read the link or code a
 * person would receive — the only place they exist in plain text.
 */
final class RecordingSecurityMessages implements SecurityMessages
{
    /** @var list<array{to: string, link: string, locale: string}> */
    public array $invitations = [];

    /** @var list<array{to: string, link: string, locale: string}> */
    public array $emailVerifications = [];

    /** @var list<array{to: string, on: string, locale: string}> */
    public array $deletions = [];

    /** @var list<array{staff: string, to: string, link: string}> */
    public array $emailChanges = [];

    /** @var list<array{phone: string, locale: string, code: string, kind: 'verify'|'sign_in'}> */
    public array $codes = [];

    /** @var list<array{to: string, locale: string, link: string}> */
    public array $passwordResets = [];

    /**
     * B2B's decisions: the note for an approval, the reason for the other two.
     *
     * @var list<array{to: string, decision: 'approved'|'rejected'|'suspended', text: string|null, locale: string}>
     */
    public array $companyDecisions = [];

    /**
     * The store each of those decisions named, in the same order (b2b.md amendment 19(c)).
     *
     * @var list<string|null>
     */
    public array $companyDecisionStores = [];

    /**
     * "Your phone number was changed", after a new number on the no-phone sign-in path (amendment 90).
     *
     * @var list<array{staff: string, to: string}>
     */
    public array $phoneChanges = [];

    /**
     * "Someone used your password and failed the app code" (amendment 91).
     *
     * @var list<array{staff: string, to: string, locked: bool}>
     */
    public array $appCodeFailures = [];

    /**
     * The provider is down for the emails of amendment 93: each throws and is not kept. A real
     * provider's failure is tested through Ops' own sender too (MessageFailureTest).
     */
    public bool $emailsFail = false;

    /**
     * Codes cannot go (ops.md §9.11): each code throws what Ops' real sender throws for any failure, and is not kept.
     */
    public bool $codesFail = false;

    private static ?self $installed = null;

    public static function install(): self
    {
        self::$installed = new self;
        app()->instance(SecurityMessages::class, self::$installed);

        return self::$installed;
    }

    /**
     * The recorder the running test installed, which the application sends through.
     */
    public static function installed(): self
    {
        $current = spl_object_id(app(SecurityMessages::class));

        // A recorder left over from an earlier test would pass every "nothing was sent" check.
        if (self::$installed === null || spl_object_id(self::$installed) !== $current) {
            throw new LogicException('RecordingSecurityMessages is not installed in this test');
        }

        return self::$installed;
    }

    public function emailVerification(CustomerDto $customer, string $link): void
    {
        $this->failIfDown();

        $this->emailVerifications[] = ['to' => $customer->email, 'link' => $link, 'locale' => $customer->locale];
    }

    public function customerDeletionScheduled(CustomerDto $customer, DateTimeImmutable $on): void
    {
        $this->deletions[] = ['to' => $customer->email, 'on' => $on->format('Y-m-d'), 'locale' => $customer->locale];
    }

    public function staffInvitation(StaffDto $staff, string $link): void
    {
        $this->failIfDown();

        $this->invitations[] = ['to' => $staff->email, 'link' => $link, 'locale' => $staff->locale];
    }

    public function passwordReset(string $email, string $locale, string $link): void
    {
        $this->passwordResets[] = ['to' => $email, 'locale' => $locale, 'link' => $link];
    }

    /**
     * The token at the end of the last password reset link.
     */
    public function lastPasswordResetToken(): string
    {
        $last = end($this->passwordResets);

        return $last === false ? '' : basename($last['link']);
    }

    public function staffEmailChange(StaffDto $staff, string $newEmail, string $link): void
    {
        $this->failIfDown();

        $this->emailChanges[] = ['staff' => $staff->id, 'to' => $newEmail, 'link' => $link];
    }

    public function staffPhoneChanged(StaffDto $staff): void
    {
        $this->failIfDown();

        $this->phoneChanges[] = ['staff' => $staff->id, 'to' => $staff->email];
    }

    public function staffAppCodeFailed(StaffDto $staff, DateTimeImmutable $at, bool $locked): void
    {
        $this->failIfDown();

        $this->appCodeFailures[] = ['staff' => $staff->id, 'to' => $staff->email, 'locked' => $locked];
    }

    public function phoneCode(string $phone, string $locale, string $code): void
    {
        if ($this->codesFail) {
            throw new CodesUnavailable;
        }

        $this->codes[] = ['phone' => $phone, 'locale' => $locale, 'code' => $code, 'kind' => 'verify'];
    }

    public function staffSignInCode(string $phone, string $locale, string $code): void
    {
        if ($this->codesFail) {
            throw new CodesUnavailable;
        }

        $this->codes[] = ['phone' => $phone, 'locale' => $locale, 'code' => $code, 'kind' => 'sign_in'];
    }

    public function companyApproved(CustomerDto $customer, ?string $note, ?string $storeId = null): void
    {
        $this->companyDecisions[] = ['to' => $customer->email, 'decision' => 'approved', 'text' => $note, 'locale' => $customer->locale];
        $this->companyDecisionStores[] = $storeId;
    }

    public function companyRejected(CustomerDto $customer, string $reason, ?string $storeId = null): void
    {
        $this->companyDecisions[] = ['to' => $customer->email, 'decision' => 'rejected', 'text' => $reason, 'locale' => $customer->locale];
        $this->companyDecisionStores[] = $storeId;
    }

    public function companySuspended(CustomerDto $customer, string $reason, ?string $storeId = null): void
    {
        $this->companyDecisions[] = ['to' => $customer->email, 'decision' => 'suspended', 'text' => $reason, 'locale' => $customer->locale];
        $this->companyDecisionStores[] = $storeId;
    }

    /**
     * The token at the end of the last invitation link.
     */
    public function lastInvitationToken(): string
    {
        $last = end($this->invitations);

        return $last === false ? '' : basename($last['link']);
    }

    public function lastEmailChangeToken(): string
    {
        $last = end($this->emailChanges);

        return $last === false ? '' : basename($last['link']);
    }

    private function failIfDown(): void
    {
        if ($this->emailsFail) {
            throw new RuntimeException('The email provider is away.');
        }
    }

    public function lastCode(): string
    {
        $last = end($this->codes);

        return $last === false ? '' : $last['code'];
    }
}
