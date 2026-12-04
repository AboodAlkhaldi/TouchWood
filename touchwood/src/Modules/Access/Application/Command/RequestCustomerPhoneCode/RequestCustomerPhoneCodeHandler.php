<?php

declare(strict_types=1);

namespace Modules\Access\Application\Command\RequestCustomerPhoneCode;

use Carbon\CarbonImmutable;
use Illuminate\Database\Connection;
use Modules\Access\Application\Customer\CurrentCustomer;
use Modules\Access\Application\Customer\PhoneWithoutCode;
use Modules\Access\Application\Permission\AccessPermissions;
use Modules\Access\Application\Security\CustomerPhoneVerification;
use Modules\Access\Application\Security\ServedPhones;
use Modules\Access\Domain\Exception\CustomerNotFound;
use Modules\Access\Domain\Exception\PhoneAlreadyInUse;
use Modules\Access\Domain\Repository\CustomerRepository;
use Modules\Access\Domain\ValueObject\CustomerPhoneCodePurpose;
use Modules\Access\Domain\ValueObject\PhoneNumber;
use Shared\Application\Authorizer;
use Shared\Application\PermissionScope;

/**
 * A code to the number the customer entered — their first, or one they are changing to (spec §1.3).
 * A number another customer already uses is refused now, when it is entered, not after the code.
 * The account keeps its current number until the code is right.
 */
final readonly class RequestCustomerPhoneCodeHandler
{
    public const string PERMISSION = AccessPermissions::ACCOUNT_VERIFY;

    public function __construct(
        private Authorizer $authorizer,
        private CurrentCustomer $current,
        private CustomerRepository $customers,
        private CustomerPhoneVerification $verification,
        private Connection $db,
        private ServedPhones $phones,
        private PhoneWithoutCode $phoneWithoutCode,
    ) {}

    /**
     * @return bool true when the number was saved without a code, not confirmed: the owner's switch is on and the
     *              account has no confirmed phone (access.md amendment 103); false when a code was sent
     *
     * @throws PhoneAlreadyInUse|CustomerNotFound
     */
    public function handle(RequestCustomerPhoneCode $command): bool
    {
        $this->authorizer->authorize(self::PERMISSION, PermissionScope::global());
        $customerId = $this->current->id(self::PERMISSION);
        $phone = PhoneNumber::of($command->phone);
        // A country SMS does not reach is refused when the number is entered (amendment 90).
        $this->phones->require($phone);

        return $this->db->transaction(function () use ($customerId, $phone): bool {
            $customer = $this->customers->byId($customerId) ?? throw new CustomerNotFound($customerId);

            if ($this->customers->phoneInUse($phone, $customer->id())) {
                throw new PhoneAlreadyInUse;
            }

            if ($this->phoneWithoutCode->isOn() && $customer->phoneVerifiedAt() === null) {
                $customer->savePhoneNotConfirmed($phone);
                $this->customers->update($customer);

                return true;
            }

            $purpose = $customer->phone() === null ? CustomerPhoneCodePurpose::Add : CustomerPhoneCodePurpose::Change;
            $this->verification->send($customer->id(), $phone, $purpose, $customer->language(), CarbonImmutable::now());

            return false;
        }, 3);
    }
}
