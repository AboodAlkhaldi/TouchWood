<?php

declare(strict_types=1);

namespace Modules\Ops\Infrastructure\Eloquent;

use Carbon\CarbonImmutable;
use DateTimeImmutable;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;
use LogicException;
use Modules\Ops\Domain\Model\DailyReportEmail;
use Modules\Ops\Domain\Model\DailyReportFile;
use Modules\Ops\Domain\Repository\DailyReports;
use Shared\Domain\ValueObject\StoreId;
use stdClass;

/** `DailyReports` in SQL (ops.md §1.11, §5): `ops.daily_reports` and `ops.daily_report_settings`. */
final readonly class DatabaseDailyReports implements DailyReports
{
    private const int IDS_A_QUERY = 30000;

    public function __construct(
        private ConnectionInterface $db,
    ) {}

    public function add(DailyReportFile $report): void
    {
        $this->db->table('ops.daily_reports')->insert(self::row($report));
    }

    public function addForEmail(DailyReportFile $report, string $settingId, DateTimeImmutable $due): bool
    {
        // The unique index answers two jobs at once: the one that lost inserts nothing.
        return $this->db->table('ops.daily_reports')->insertOrIgnore([
            ...self::row($report),
            'email_setting_id' => $settingId,
            'email_due_at' => Moment::of($due),
        ]) === 1;
    }

    public function emailMade(string $settingId, DateTimeImmutable $due): bool
    {
        return $this->db->table('ops.daily_reports')->where('email_setting_id', $settingId)->where('email_due_at', Moment::of($due))->exists();
    }

    /** @return array<string, mixed> */
    private static function row(DailyReportFile $report): array
    {
        return [
            'id' => $report->id,
            'store_id' => $report->store?->value,
            'day' => $report->day,
            'past_day' => $report->pastDay,
            'made_by' => $report->madeBy,
            'made_at' => Moment::of($report->madeAt),
            'locale' => $report->locale,
            'file' => $report->file,
            'bytes' => $report->bytes,
            'emailed_at' => $report->emailedAt === null ? null : Moment::of($report->emailedAt),
        ];
    }

    public function find(string $id): ?DailyReportFile
    {
        $row = $this->db->table('ops.daily_reports')->where('id', $id)->first();

        return $row instanceof stdClass ? self::report($row) : null;
    }

    public function page(?array $stores, bool $allStores, ?string $after, int $limit): array
    {
        $which = static function (Builder $seen) use ($stores, $allStores): Builder {
            if ($stores === []) {
                return $allStores ? $seen->whereNull('store_id') : $seen->whereIn('store_id', []);
            }

            if ($stores === null) {
                return $allStores ? $seen : $seen->whereNotNull('store_id');
            }

            $seen->whereIn('store_id', array_map(static fn (StoreId $store): string => $store->value, $stores));

            return $allStores ? $seen->orWhereNull('store_id') : $seen;
        };
        $query = $this->db->table('ops.daily_reports')->where($which);

        if ($after !== null) {
            // The cursor is a row the reader may see; anything else ends the list.
            $row = $this->db->table('ops.daily_reports')->where('id', $after)->where($which)->first(['made_at', 'id']);
            if (! $row instanceof stdClass) {
                return [];
            }
            $query->whereRowValues(['made_at', 'id'], '<', [(string) $row->made_at, (string) $row->id]);
        }

        /** @var list<stdClass> $rows */
        $rows = $query->orderByDesc('made_at')->orderByDesc('id')->limit($limit)->get()->all();

        return array_map(self::report(...), $rows);
    }

    public function markEmailed(string $id, DateTimeImmutable $at): void
    {
        $report = $this->db->table('ops.daily_reports')->where('id', $id);
        // GREATEST: a clock that steps back never writes a send before the report was made.
        $report->update(['emailed_at' => Moment::notBefore($report, 'made_at', $at)]);
    }

    public function prune(DateTimeImmutable $before): array
    {
        // The rows read under their locks are the ones deleted: a second prune at once waits, then finds them gone.
        return $this->db->transaction(function () use ($before): array {
            $rows = $this->db->table('ops.daily_reports')->where('made_at', '<', Moment::of($before))->lockForUpdate()->get(['id', 'file'])->all();

            foreach (array_chunk(array_map(static fn (stdClass $row): string => (string) $row->id, $rows), self::IDS_A_QUERY) as $ids) {
                $this->db->table('ops.daily_reports')->whereIn('id', $ids)->delete();
            }

            return array_values(array_map(static fn (stdClass $row): string => (string) $row->file, $rows));
        });
    }

    public function email(string $staffId, ?StoreId $store): ?DailyReportEmail
    {
        $row = $this->settingOf($staffId, $store)->first();

        return $row instanceof stdClass ? self::setting($row) : null;
    }

    public function emailById(string $id): ?DailyReportEmail
    {
        $row = $this->db->table('ops.daily_report_settings')->where('id', $id)->first();

        return $row instanceof stdClass ? self::setting($row) : null;
    }

    public function emailsOf(string $staffId): array
    {
        /** @var list<stdClass> $rows */
        $rows = $this->db->table('ops.daily_report_settings')->where('staff_id', $staffId)->orderByRaw('store_id NULLS FIRST')->get()->all();

        return array_map(self::setting(...), $rows);
    }

    public function setEmail(string $newId, string $staffId, ?StoreId $store, bool $isOn, string $sendAt, ?DateTimeImmutable $nextDueAt, DateTimeImmutable $now): DailyReportEmail
    {
        if ($this->db->transactionLevel() === 0) {
            throw new LogicException('A daily report email is set inside a transaction: the row it makes or changes stays locked, so the row read back is its own.');
        }

        $next = $nextDueAt === null ? null : Moment::of($nextDueAt);
        $updated = Moment::of($now);
        $made = $this->db->table('ops.daily_report_settings')->insertOrIgnore([
            'id' => $newId, 'staff_id' => $staffId, 'store_id' => $store?->value, 'is_on' => $isOn, 'send_at' => $sendAt,
            'version' => 1, 'next_due_at' => $next, 'updated_at' => $updated,
        ]) === 1;

        if (! $made) {
            $this->settingOf($staffId, $store)->increment('version', 1, ['is_on' => $isOn, 'send_at' => $sendAt, 'next_due_at' => $next, 'updated_at' => $updated]);
        }

        $row = $this->settingOf($staffId, $store)->first();

        return self::setting($row instanceof stdClass ? $row : throw new LogicException('The upsert left no row.'));
    }

    public function advanceEmail(string $id, int $version, DateTimeImmutable $due, DateTimeImmutable $next): bool
    {
        return $this->db->table('ops.daily_report_settings')
            ->where('id', $id)->where('version', $version)->where('is_on', true)->where('next_due_at', Moment::of($due))
            ->update(['next_due_at' => Moment::of($next)]) === 1;
    }

    public function switchEmailOff(string $id, int $version, DateTimeImmutable $now): void
    {
        $this->db->table('ops.daily_report_settings')->where('id', $id)->where('version', $version)
            ->increment('version', 1, ['is_on' => false, 'next_due_at' => null, 'updated_at' => Moment::of($now)]);
    }

    private function settingOf(string $staffId, ?StoreId $store): Builder
    {
        $setting = $this->db->table('ops.daily_report_settings')->where('staff_id', $staffId);

        return $store === null ? $setting->whereNull('store_id') : $setting->where('store_id', $store->value);
    }

    private static function report(stdClass $row): DailyReportFile
    {
        return new DailyReportFile(
            (string) $row->id,
            $row->store_id === null ? null : StoreId::fromString((string) $row->store_id),
            (string) $row->day,
            (bool) $row->past_day,
            (string) $row->made_by,
            CarbonImmutable::parse((string) $row->made_at)->toDateTimeImmutable(),
            (string) $row->locale,
            (string) $row->file,
            (int) $row->bytes,
            $row->emailed_at === null ? null : CarbonImmutable::parse((string) $row->emailed_at)->toDateTimeImmutable(),
        );
    }

    private static function setting(stdClass $row): DailyReportEmail
    {
        return new DailyReportEmail(
            (string) $row->id,
            (string) $row->staff_id,
            $row->store_id === null ? null : StoreId::fromString((string) $row->store_id),
            (bool) $row->is_on,
            (string) $row->send_at,
            (int) $row->version,
            CarbonImmutable::parse((string) $row->updated_at)->toDateTimeImmutable(),
            $row->next_due_at === null ? null : CarbonImmutable::parse((string) $row->next_due_at)->toDateTimeImmutable(),
        );
    }
}
