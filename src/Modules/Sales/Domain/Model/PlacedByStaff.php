<?php

declare(strict_types=1);

namespace Modules\Sales\Domain\Model;

use Modules\Sales\Domain\Exception\InvalidSalesAttribute;

/**
 * An order a staff member placed for the customer (changes-2026-12.md §4.3, owner 2026-12-17): who placed it and **their
 * note, required, 1-500 characters** (Q37 (a), P27) - kept on the order, shown as "Placed by <staff>" and in the audit
 * log. The terms the order keeps were confirmed by them by phone (P28): the customer ticked nothing.
 */
final readonly class PlacedByStaff
{
    /** The most the note may hold (P27). */
    public const int MOST = 500;

    /**
     * The note once the customer's account is anonymized (`ForgetCustomer`): a staff member's words may name the customer, so
     * they go; a fixed text keeps the column's 1-500 rule, and the order page words it in the reader's language.
     */
    public const string NOTE_FORGOTTEN = '[removed: the customer\'s account was deleted]';

    public string $staffId;

    public string $note;

    /** @throws InvalidSalesAttribute */
    public function __construct(string $staffId, string $note)
    {
        $this->staffId = strtolower(trim($staffId));
        $this->note = trim($note);

        if ($this->note === '' || mb_strlen($this->note) > self::MOST) {
            throw new InvalidSalesAttribute('note', 'words from 1 to '.self::MOST.' characters');
        }
    }
}
