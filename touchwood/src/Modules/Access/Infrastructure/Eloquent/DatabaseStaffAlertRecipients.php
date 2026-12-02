<?php

declare(strict_types=1);

namespace Modules\Access\Infrastructure\Eloquent;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Modules\Access\Application\Query\StaffAlertRecipients;
use Modules\Access\Public\Dto\StaffAlertRecipientDto;
use Modules\Access\Public\Enums\StaffNotificationTopic;

/**
 * One statement for every recipient of an alert (amendment 80), the rules of CachedGrantsReader
 * written as SQL: an action reaches the stores of the person's store row, narrowed by its own
 * exception when it has one (amendment 59): the store must lie in both (the caller passes only
 * per-store permissions). A Super Admin holds everything and is never
 * hidden here - no person reads this list.
 */
final readonly class DatabaseStaffAlertRecipients implements StaffAlertRecipients
{
    public function __construct(
        private ConnectionInterface $db,
    ) {}

    public function recipients(string $storeId, StaffNotificationTopic $topic, string $permission, bool $byRole, bool $adminOnly): array
    {
        $store = strtolower($storeId);

        $rows = $this->db->table('access.staff_users as s')
            ->leftJoin('access.role_assignments as a', 'a.staff_user_id', '=', 's.id')
            ->leftJoin('access.roles as r', 'r.id', '=', 'a.role_id')
            ->leftJoin('access.role_assignment_exceptions as e', static fn (JoinClause $join) => $join->on('e.staff_user_id', '=', 's.id')->where('e.permission', $permission))
            ->leftJoin('access.staff_notification_preferences as np', static fn (JoinClause $join) => $join->on('np.staff_user_id', '=', 's.id')->where('np.topic', $topic->value))
            ->where('s.status', 'ACTIVE')
            ->where(function (Builder $who) use ($permission, $store, $byRole, $adminOnly): void {
                $who->where('s.is_super_admin', true);

                if (! $byRole) {
                    return;
                }

                $who->orWhere(function (Builder $role) use ($permission, $store, $adminOnly): void {
                    $role->whereExists(fn (Builder $held) => $held->selectRaw('1')->from('access.role_permissions as p')
                        ->whereColumn('p.role_id', 'a.role_id')->where('p.permission', $permission));

                    if ($adminOnly) {
                        $role->where('r.level', 'ADMIN');
                    }

                    $role->where(fn (Builder $row) => $row->where('a.access_level', 'ALL_STORES')
                        ->orWhereExists(fn (Builder $in) => $in->selectRaw('1')->from('access.role_assignment_stores as st')
                            ->whereColumn('st.staff_user_id', 's.id')->where('st.store_id', $store)));

                    $role->where(fn (Builder $exception) => $exception->whereNull('e.staff_user_id')
                        ->orWhere('e.access_level', 'ALL_STORES')
                        ->orWhereExists(fn (Builder $in) => $in->selectRaw('1')->from('access.role_assignment_exception_stores as es')
                            ->whereColumn('es.staff_user_id', 's.id')->whereColumn('es.permission', 'e.permission')->where('es.store_id', $store)));
                });
            })
            ->orderBy('s.id')
            ->select('s.id', 's.locale', 's.email', 's.phone', 's.critical_sms')
            ->selectRaw('coalesce(np.panel, true) AS panel, coalesce(np.email, false) AS by_email')
            ->get();

        $recipients = [];

        foreach ($rows as $row) {
            $recipients[] = new StaffAlertRecipientDto(
                (string) $row->id,
                (string) $row->locale,
                (string) $row->email,
                $row->phone === null ? null : (string) $row->phone,
                (bool) $row->panel,
                (bool) $row->by_email,
                (bool) $row->critical_sms,
            );
        }

        return $recipients;
    }
}
