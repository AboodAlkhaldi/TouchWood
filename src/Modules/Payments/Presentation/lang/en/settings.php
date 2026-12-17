<?php

declare(strict_types=1);

// Payments' settings as the settings page names them (PaymentsSettings, payments.md §5).
return [
    'module' => 'Payments',

    'timers.window_minutes' => 'Time on the Bank\'s Page (Minutes)',
    'timers.wait_minutes' => 'Wait for the Bank\'s Answer After It (Minutes)',
    'timers.hold_minutes' => 'Hold Limit for an Unanswered Payment (Minutes)',
    'transfer.check_hours' => 'Hours to Check a Bank Transfer',
    'bank.iban' => 'IBAN Customers Transfer To',
    'bank.name' => 'Bank Name',
    'bank.holder' => 'Account Holder',

    // The ways to pay, six switches (WaysToPaySettings, changes-2026-12.md §1.2): a Super Admin's.
    'ways.individual.online' => 'Individuals: Online Payment',
    'ways.individual.transfer' => 'Individuals: Bank Transfer',
    'ways.individual.staff' => 'Individuals: Staff Contact',
    'ways.company.online' => 'Companies: Online Payment',
    'ways.company.transfer' => 'Companies: Bank Transfer',
    'ways.company.staff' => 'Companies: Staff Contact',

    // Beside a switch that is on and whose way cannot work, and beside a Staff contact offered all the same (§1.2 #2, #3).
    'note.gateway_off' => 'The gateway is off',
    'note.no_gateway' => 'The gateway is not set up',
    'note.key_rejected' => 'The gateway is stopped: MyFatoorah refused its key',
    'note.no_bank_account' => 'The bank account is not filled in',
    'note.staff_anyway' => 'Offered all the same: no other way can be offered',

    // The section's line (PaymentsSettingsLine, §1.2, gap 8.8): the two parts, joined with " · ".
    'line.online.off' => 'Online payment: off — checkout offers the store\'s other ways until a gateway is set up',
    'line.online.test' => 'Online payment: TEST mode — no real money is taken',
    'line.online.on' => 'Online payment: on',
    'line.online.key_rejected' => 'Online payment: stopped — MyFatoorah refused the key; checkout offers the store\'s other ways until a new one is saved',
    'line.bank_transfer.on' => 'Bank transfer: on',
    'line.bank_transfer.off' => 'Bank transfer: temporarily off — fill in all three to turn it on.',
    // The ways offered now, per account type, after the two above (changes-2026-12.md §1.3, P3).
    'line.ways.individuals' => 'Individuals: :ways',
    'line.ways.companies' => 'Companies: :ways',
    'line.ways.online' => 'Online',
    'line.ways.transfer' => 'Bank transfer',
    'line.ways.staff' => 'Staff contact',
    'line.ways.and' => ', ',
];
