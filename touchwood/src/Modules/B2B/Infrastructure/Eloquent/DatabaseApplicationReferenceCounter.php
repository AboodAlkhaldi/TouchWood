<?php

declare(strict_types=1);

namespace Modules\B2B\Infrastructure\Eloquent;

use Illuminate\Database\ConnectionInterface;
use LogicException;
use Modules\B2B\Domain\Repository\ApplicationReferenceCounter;
use Modules\B2B\Domain\ValueObject\ApplicationReference;

/**
 * The year's count, one row per year in `b2b.application_reference_counters` (b2b.md §5, amendment
 * 14(g)).
 *
 * The year's row is added, or locked and moved on, and its number returned. The lock holds the
 * row until the transaction ends — a second send the same year waits for the first — and a
 * rolled-back send takes its number back with it, so a year's numbers have no gaps. That is only
 * true inside a transaction, which is why it refuses to run outside one.
 */
final readonly class DatabaseApplicationReferenceCounter implements ApplicationReferenceCounter
{
    private const string TABLE = 'b2b.application_reference_counters';

    public function __construct(
        private ConnectionInterface $db,
    ) {}

    public function next(int $year): ApplicationReference
    {
        if ($this->db->transactionLevel() === 0) {
            throw new LogicException('An application number is taken only inside the send\'s transaction.');
        }

        if ($this->db->table(self::TABLE)->insertOrIgnore(['year' => $year, 'last_number' => 1]) === 1) {
            return ApplicationReference::of($year, 1);
        }

        $number = (int) $this->db->table(self::TABLE)->where('year', $year)->lockForUpdate()->value('last_number') + 1;
        $this->db->table(self::TABLE)->where('year', $year)->update(['last_number' => $number]);

        return ApplicationReference::of($year, $number);
    }
}
