<?php

declare(strict_types=1);

namespace Modules\Access\Domain\Model;

use DateTimeImmutable;
use LogicException;
use Modules\Access\Domain\Exception\InvalidAccessAttribute;
use Modules\Access\Domain\Exception\InvalidCustomerStatus;
use Modules\Access\Domain\ValueObject\EmailAddress;
use Modules\Access\Domain\ValueObject\Language;
use Modules\Access\Domain\ValueObject\PhoneNumber;
use Modules\Access\Public\Enums\AccountType;
use Modules\Access\Public\Enums\CustomerStatus;
use Modules\Access\Public\Enums\MarketingConsentSource;

/**
 * A customer account (Access spec §1.1, §1.2, §4.1): one account for every store.
 *
 * What never changes: the email (a customer who needs another one registers again), the account
 * type, and the home store — until the account is anonymized, when the email is replaced by a
 * placeholder and the old address is free again (spec §1.10). What only moves forward: a verified
 * email is never unverified again, and once a phone is verified the account always has one.
 * Blocking stops signing in; it is a separate column from the deletion, so a blocked account's
 * deletion still runs (spec §4.1).
 */
final class Customer
{
    /** What an anonymized account is called wherever a name is still shown (handoff §7.9). */
    public const string DELETED_NAME = 'Deleted customer';

    /** @var list<string> */
    private array $changed = [];

    private function __construct(
        private readonly string $id,
        // Not readonly for one reason: anonymizing replaces it with a placeholder (spec §1.10).
        private EmailAddress $email,
        private string $passwordHash,
        private string $firstName,
        private string $lastName,
        private readonly AccountType $accountType,
        private CustomerStatus $status,
        private ?DateTimeImmutable $emailVerifiedAt,
        private ?PhoneNumber $phone,
        private ?DateTimeImmutable $phoneVerifiedAt,
        private Language $language,
        private readonly string $homeStoreId,
        private string $lastStoreId,
        private readonly ?string $termsVersion,
        private readonly DateTimeImmutable $termsAcceptedAt,
        private ?DateTimeImmutable $deletionScheduledFor = null,
        private ?DateTimeImmutable $anonymizedAt = null,
        private int $sessionVersion = 0,
        private bool $marketingConsent = false,
        private ?DateTimeImmutable $marketingConsentChangedAt = null,
        private ?MarketingConsentSource $marketingConsentSource = null,
        private readonly ?string $termsPolicyId = null,
        private readonly ?int $termsPolicyVersion = null,
        private readonly ?string $privacyPolicyId = null,
        private readonly ?int $privacyPolicyVersion = null,
    ) {}

    /**
     * A new account: active at once, with the email unverified and no phone yet. Only ordering
     * waits for both verifications (spec §1.2); browsing and a cart do not.
     *
     * @param  string  $storeId  the store they registered in: their home store, fixed
     * @param  string|null  $termsPolicyId  that store's published Terms and Conditions they accepted (flags-2026-11.md
     *                                      S3.4, F18); null while the store had none published
     * @param  int|null  $termsPolicyVersion  the version of its text they accepted, with the policy or not at all
     * @param  bool  $marketingConsent  the "offers and news" box, unticked unless they ticked it (amendment 79)
     * @param  string|null  $privacyPolicyId  that store's published Privacy Policy, which the same tick accepts (owner,
     *                                        2026-11-20); null while the store had none published
     * @param  int|null  $privacyPolicyVersion  its version, with the policy or not at all
     *
     * @throws InvalidAccessAttribute a policy without its version, or a version below 1
     */
    public static function register(
        string $id,
        EmailAddress $email,
        string $passwordHash,
        string $firstName,
        string $lastName,
        AccountType $accountType,
        Language $language,
        string $storeId,
        ?string $termsPolicyId,
        ?int $termsPolicyVersion,
        DateTimeImmutable $at,
        bool $marketingConsent = false,
        ?string $privacyPolicyId = null,
        ?int $privacyPolicyVersion = null,
    ): self {
        self::policy('terms', $termsPolicyId, $termsPolicyVersion);
        self::policy('privacy', $privacyPolicyId, $privacyPolicyVersion);

        return new self(
            $id, $email, $passwordHash, $firstName, $lastName, $accountType, CustomerStatus::Active,
            null, null, null, $language, $storeId, $storeId, null, $at,
            marketingConsent: $marketingConsent,
            marketingConsentChangedAt: $marketingConsent ? $at : null,
            marketingConsentSource: $marketingConsent ? MarketingConsentSource::Registration : null,
            termsPolicyId: $termsPolicyId === null ? null : strtolower($termsPolicyId),
            termsPolicyVersion: $termsPolicyVersion,
            privacyPolicyId: $privacyPolicyId === null ? null : strtolower($privacyPolicyId),
            privacyPolicyVersion: $privacyPolicyVersion,
        );
    }

    /**
     * A policy accepted at sign-up (flags-2026-11.md S3.4): its id and version together or neither, a version of 1 or
     * more - so the database never receives one it could not show staff.
     *
     * @throws InvalidAccessAttribute
     */
    private static function policy(string $name, ?string $id, ?int $version): void
    {
        if (($id === null) !== ($version === null)) {
            throw new InvalidAccessAttribute("{$name}_policy", 'the policy and its version together');
        }

        if ($id !== null && preg_match('/\A[0-9a-z]{26}\z/', strtolower($id)) !== 1) {
            throw new InvalidAccessAttribute("{$name}_policy", 'a policy id');
        }

        if ($version !== null && $version < 1) {
            throw new InvalidAccessAttribute("{$name}_policy_version", 'a policy version is 1 or more');
        }
    }

    public static function reconstitute(
        string $id,
        EmailAddress $email,
        string $passwordHash,
        string $firstName,
        string $lastName,
        AccountType $accountType,
        CustomerStatus $status,
        ?DateTimeImmutable $emailVerifiedAt,
        ?PhoneNumber $phone,
        ?DateTimeImmutable $phoneVerifiedAt,
        Language $language,
        string $homeStoreId,
        string $lastStoreId,
        ?string $termsVersion,
        DateTimeImmutable $termsAcceptedAt,
        ?DateTimeImmutable $deletionScheduledFor = null,
        ?DateTimeImmutable $anonymizedAt = null,
        int $sessionVersion = 0,
        bool $marketingConsent = false,
        ?DateTimeImmutable $marketingConsentChangedAt = null,
        ?MarketingConsentSource $marketingConsentSource = null,
        ?string $termsPolicyId = null,
        ?int $termsPolicyVersion = null,
        ?string $privacyPolicyId = null,
        ?int $privacyPolicyVersion = null,
    ): self {
        if ($sessionVersion < 0) {
            throw new InvalidAccessAttribute('session_version', 'zero or more');
        }

        return new self(
            $id, $email, $passwordHash, $firstName, $lastName, $accountType, $status,
            $emailVerifiedAt, $phone, $phoneVerifiedAt, $language, $homeStoreId, $lastStoreId,
            $termsVersion, $termsAcceptedAt, $deletionScheduledFor, $anonymizedAt, $sessionVersion,
            $marketingConsent, $marketingConsentChangedAt, $marketingConsentSource, $termsPolicyId, $termsPolicyVersion,
            $privacyPolicyId, $privacyPolicyVersion,
        );
    }

    /**
     * Offers and news, yes or no (amendment 79): by the customer — at registration or in their
     * account — or withdrawn by an unsubscribe Ops received. The same answer again changes nothing.
     *
     * @throws InvalidAccessAttribute when a withdrawal's source would give consent
     */
    public function changeMarketingConsent(bool $consent, MarketingConsentSource $source, DateTimeImmutable $at): void
    {
        $this->refuseWhenAnonymized();

        if ($consent && in_array($source, MarketingConsentSource::withdrawals(), true)) {
            throw new InvalidAccessAttribute('marketing_consent', 'an unsubscribe only withdraws consent');
        }

        if ($this->marketingConsent === $consent) {
            return;
        }

        $this->marketingConsent = $consent;
        $this->marketingConsentChangedAt = $at;
        $this->marketingConsentSource = $source;
        $this->markChanged('marketing_consent');
    }

    /**
     * A new password — changed by its owner or reset by email link. Every session signed in before
     * it ends (spec §1.8): the session version moves on.
     */
    public function changePassword(string $passwordHash): void
    {
        $this->refuseWhenAnonymized();
        $this->passwordHash = $passwordHash;
        $this->sessionVersion++;
        $this->markChanged('password');
    }

    /**
     * Where they last shopped: after signing in, on any device, they land there (spec §1.1).
     */
    public function moveToStore(string $storeId): void
    {
        if ($this->lastStoreId === $storeId) {
            return;
        }

        $this->lastStoreId = $storeId;
        $this->markChanged('last_store_id');
    }

    /**
     * The verification link was used. Verifying again changes nothing: the first time stands.
     */
    public function verifyEmail(DateTimeImmutable $at): void
    {
        if ($this->emailVerifiedAt !== null) {
            return;
        }

        $this->emailVerifiedAt = $at;
        $this->markChanged('email_verified_at');
    }

    /**
     * The code sent to this number was right: it becomes the account's phone, verified. The old
     * number stayed live until now (spec §1.3), and a phone is never removed once set.
     */
    public function verifyPhone(PhoneNumber $phone, DateTimeImmutable $at): void
    {
        if ($this->phone !== null && $this->phone->equals($phone) && $this->phoneVerifiedAt !== null) {
            return;
        }

        $this->phone = $phone;
        $this->phoneVerifiedAt = $at;
        $this->markChanged('phone');
    }

    /**
     * The owner's switch while codes cannot be sent (access.md amendment 103): the number is kept, not confirmed. Only
     * for an account with no confirmed phone - a confirmed one changes by code, as ever.
     */
    public function savePhoneNotConfirmed(PhoneNumber $phone): void
    {
        if ($this->phoneVerifiedAt !== null) {
            throw new LogicException('A confirmed phone changes by code only.');
        }

        $this->phone = $phone;
        $this->markChanged('phone');
    }

    public function updateName(string $firstName, string $lastName): void
    {
        if ($this->firstName === $firstName && $this->lastName === $lastName) {
            return;
        }

        $this->firstName = $firstName;
        $this->lastName = $lastName;
        $this->markChanged('name');
    }

    public function changeLanguage(Language $language): void
    {
        if ($this->language === $language) {
            return;
        }

        $this->language = $language;
        $this->markChanged('locale');
    }

    /**
     * The person's part of handoff §7.4: Sales adds the company's part for a company account. A phone not confirmed
     * counts only while the owner's switch says so (access.md amendment 103), handed in by the caller.
     */
    public function mayOrder(bool $phoneWithoutCode = false): bool
    {
        return $this->status === CustomerStatus::Active
            && $this->emailVerifiedAt !== null
            && $this->phone !== null
            && ($this->phoneVerifiedAt !== null || $phoneWithoutCode)
            && $this->deletionScheduledFor === null
            && $this->anonymizedAt === null;
    }

    /**
     * The customer asked for their account to be deleted (spec §1.10): it is locked for ordering
     * at once, and anonymized on that date unless they sign in first.
     *
     * **Every session of theirs ends now** (owner, 2026-09-20; amendment 45): they are signed out
     * of every device the moment they confirm, so nothing of the account can be used while it waits
     * — and signing in again, which is what undoes a deletion, is the only way back in.
     */
    public function scheduleDeletion(DateTimeImmutable $on): void
    {
        $this->refuseWhenAnonymized();

        if ($this->deletionScheduledFor !== null) {
            return;
        }

        $this->deletionScheduledFor = $on;
        $this->sessionVersion++;
        $this->markChanged('deletion_scheduled_for');
    }

    /**
     * They signed in, or asked for it to stop (spec §1.10, amendment 43).
     */
    public function cancelDeletion(): void
    {
        $this->refuseWhenAnonymized();

        if ($this->deletionScheduledFor === null) {
            return;
        }

        $this->deletionScheduledFor = null;
        $this->markChanged('deletion_scheduled_for');
    }

    /**
     * Staff block an account (spec §1.1, §3.3): every session of theirs ends on its next request,
     * and only the right password is told that the account is blocked (spec §1.8).
     *
     * @throws InvalidCustomerStatus when it is already blocked
     */
    public function block(): void
    {
        $this->refuseWhenAnonymized();

        if ($this->status === CustomerStatus::Blocked) {
            throw new InvalidCustomerStatus('blocked', 'already blocked');
        }

        $this->status = CustomerStatus::Blocked;
        $this->markChanged('status');
    }

    /**
     * @throws InvalidCustomerStatus when it is not blocked
     */
    public function unblock(): void
    {
        $this->refuseWhenAnonymized();

        if ($this->status === CustomerStatus::Active) {
            throw new InvalidCustomerStatus('unblocked', 'not blocked');
        }

        $this->status = CustomerStatus::Active;
        $this->markChanged('status');
    }

    /**
     * The deletion runs (spec §1.10, amendment 43): nothing that names a person is left, the
     * account can never sign in again, and its old email is free for a new account. The id, the
     * account type, the home store and the dates stay, so counts and other modules' keys hold.
     *
     * @param  EmailAddress  $email  the placeholder that takes the old address's place
     * @param  string  $passwordHash  a value no password can match
     *
     * @throws InvalidCustomerStatus when it was anonymized already
     */
    public function anonymize(EmailAddress $email, string $passwordHash, DateTimeImmutable $at): void
    {
        $this->refuseWhenAnonymized();

        $this->email = $email;
        $this->passwordHash = $passwordHash;
        $this->firstName = self::DELETED_NAME;
        $this->lastName = self::DELETED_NAME;
        $this->emailVerifiedAt = null;
        $this->phone = null;
        $this->phoneVerifiedAt = null;
        $this->deletionScheduledFor = null;
        // Consent is personal data too (amendment 79): nothing says what this person agreed to.
        $this->marketingConsent = false;
        $this->marketingConsentChangedAt = null;
        $this->marketingConsentSource = null;
        $this->anonymizedAt = $at;
        // Every session of theirs ends at its next request, whatever it holds.
        $this->sessionVersion++;
        $this->markChanged('anonymized');
    }

    public function isAnonymized(): bool
    {
        return $this->anonymizedAt !== null;
    }

    public function anonymizedAt(): ?DateTimeImmutable
    {
        return $this->anonymizedAt;
    }

    /**
     * @throws InvalidCustomerStatus
     */
    private function refuseWhenAnonymized(): void
    {
        if ($this->anonymizedAt !== null) {
            throw new InvalidCustomerStatus('changed', 'the account was deleted');
        }
    }

    public function id(): string
    {
        return $this->id;
    }

    public function email(): EmailAddress
    {
        return $this->email;
    }

    public function passwordHash(): string
    {
        return $this->passwordHash;
    }

    public function firstName(): string
    {
        return $this->firstName;
    }

    public function lastName(): string
    {
        return $this->lastName;
    }

    public function accountType(): AccountType
    {
        return $this->accountType;
    }

    public function status(): CustomerStatus
    {
        return $this->status;
    }

    public function emailVerifiedAt(): ?DateTimeImmutable
    {
        return $this->emailVerifiedAt;
    }

    public function phone(): ?PhoneNumber
    {
        return $this->phone;
    }

    public function phoneVerifiedAt(): ?DateTimeImmutable
    {
        return $this->phoneVerifiedAt;
    }

    public function language(): Language
    {
        return $this->language;
    }

    public function homeStoreId(): string
    {
        return $this->homeStoreId;
    }

    public function lastStoreId(): string
    {
        return $this->lastStoreId;
    }

    /** The version typed into the retired setting, kept for the accounts made before it retired (F18); null since. */
    public function termsVersion(): ?string
    {
        return $this->termsVersion;
    }

    /** The store's Terms and Conditions accepted at sign-up (flags-2026-11.md S3.4, F18); null when it had none published. */
    public function termsPolicyId(): ?string
    {
        return $this->termsPolicyId;
    }

    public function termsPolicyVersion(): ?int
    {
        return $this->termsPolicyVersion;
    }

    /** The store's Privacy Policy accepted at sign-up (owner, 2026-11-20); null when it had none published. */
    public function privacyPolicyId(): ?string
    {
        return $this->privacyPolicyId;
    }

    public function privacyPolicyVersion(): ?int
    {
        return $this->privacyPolicyVersion;
    }

    public function termsAcceptedAt(): DateTimeImmutable
    {
        return $this->termsAcceptedAt;
    }

    /**
     * Set while a deletion is pending (spec §1.10): they cannot order meanwhile.
     */
    public function deletionScheduledFor(): ?DateTimeImmutable
    {
        return $this->deletionScheduledFor;
    }

    public function marketingConsent(): bool
    {
        return $this->marketingConsent;
    }

    public function marketingConsentChangedAt(): ?DateTimeImmutable
    {
        return $this->marketingConsentChangedAt;
    }

    public function marketingConsentSource(): ?MarketingConsentSource
    {
        return $this->marketingConsentSource;
    }

    /**
     * A session signed in under an older version has ended (spec §1.8).
     */
    public function sessionVersion(): int
    {
        return $this->sessionVersion;
    }

    /**
     * What changed since the last call, for the audit entry; the list starts again.
     *
     * @return list<string>
     */
    public function pullChanges(): array
    {
        $changed = $this->changed;
        $this->changed = [];

        return $changed;
    }

    private function markChanged(string $attribute): void
    {
        if (! in_array($attribute, $this->changed, true)) {
            $this->changed[] = $attribute;
        }
    }
}
