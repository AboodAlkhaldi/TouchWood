<?php

declare(strict_types=1);

namespace Modules\Payments\Public\Dto;

/**
 * The store's three ways-to-pay switches for one account type (changes-2026-12.md §1.2): which ways the store
 * allows it. A switch on does not offer its way by itself: Online also needs the gateway (`availability`), Bank
 * transfer the bank account (`bankAccount`); Sales decides what is offered.
 */
final readonly class PaymentWaysDto
{
    public function __construct(
        public bool $online,
        public bool $transfer,
        public bool $staff,
    ) {}
}
