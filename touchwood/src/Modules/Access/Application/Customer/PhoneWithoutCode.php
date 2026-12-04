<?php

declare(strict_types=1);

namespace Modules\Access\Application\Customer;

/**
 * The owner's TEMPORARY switch while codes cannot be sent (2026-12-03, access.md amendment 103; config
 * `access.storefront.phone_without_code`, ACCESS_PHONE_WITHOUT_CODE): a customer's number is saved without a code,
 * marked not confirmed, and still lets them order and send a company application. Read once per request.
 */
final readonly class PhoneWithoutCode
{
    public function __construct(private bool $on) {}

    public function isOn(): bool
    {
        return $this->on;
    }
}
