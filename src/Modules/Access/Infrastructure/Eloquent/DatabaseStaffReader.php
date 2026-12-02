<?php

declare(strict_types=1);

namespace Modules\Access\Infrastructure\Eloquent;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;
use Modules\Access\Application\Query\StaffReader;
use Shared\Domain\Text\LatinDigits;
use Shared\Infrastructure\Persistence\Ulids;
use stdClass;

/**
 * One statement per page: each staff member with their role and the stores they work in, so a
 * screen never asks again per row.
 *
 * Who the reader may see is part of the statement — both for the rows and for the count. Dropping
 * rows afterwards would return short pages and a total that counted people they may not see, which
 * is a headcount of stores they do not cover (review of step 6).
 */
final readonly class DatabaseStaffReader implements StaffReader
{
    public function __construct(
        private ConnectionInterface $db,
    ) {}

    public function staff(?array $readerStoreIds, bool $fullView, ?string $search, ?string $status, int $page, int $perPage): array
    {
        $withSuperAdmins = $fullView;

        // A reader who is not a Super Admin sees an admin as a name and a role only (amendments 43,
        // 44(e); the status, owner 2026-09-21). A filter on what they cannot see must not answer
        // about it either: ticking "disabled" would otherwise tell them which admins are disabled,
        // and a search would confirm an admin's email or phone by whether the row comes back.
        // coalesce, because a staff member with no role has no level: NULL would make the whole
        // condition NULL, and NOT NULL is NULL too, which drops the row from the page and the
        // total instead of showing it (review of step 7; the same trap as a CHECK that is NULL).
        $hidden = static fn (Builder $admin) => $admin->where('s.was_super_admin', true)->orWhereRaw("coalesce(r.level, '') = 'ADMIN'");

        $filter = static function (Builder $query) use ($readerStoreIds, $withSuperAdmins, $hidden, $search, $status): void {
            // Never a Super Admin — nor a former one — whoever reads: to a Super Admin they are a
            // section of their own, and to anyone else they do not exist (amendments 43(a), 54, 57).
            $query->where('s.was_super_admin', false);

            if ($readerStoreIds !== null) {
                // Theirs only when every store of theirs is one of the reader's, and they have some:
                // "all stores" or no role at all is nobody's to see but a Super Admin's (amendment 9).
                $stores = array_map(strtolower(...), $readerStoreIds);

                $query->where('a.access_level', 'SELECTED_STORES')
                    ->whereExists(static fn (Builder $in) => $in->selectRaw('1')->from('access.role_assignment_stores as st')
                        ->whereColumn('st.staff_user_id', 's.id'))
                    ->whereNotExists(static fn (Builder $outside) => $outside->selectRaw('1')->from('access.role_assignment_stores as st')
                        ->whereColumn('st.staff_user_id', 's.id')->whereNotIn('st.store_id', $stores));
            }

            if ($status !== null) {
                $query->where(static function (Builder $shown) use ($status, $withSuperAdmins, $hidden): void {
                    $shown->where('s.status', $status);

                    if (! $withSuperAdmins) {
                        $shown->orWhere($hidden);
                    }
                });
            }

            if ($search !== null && trim($search) !== '') {
                $like = self::like($search);
                // A phone is saved in Latin digits, so it is searched in Latin however it was typed
                // (amendment 63); names and emails as typed.
                $phone = self::like(LatinDigits::of($search));

                // The name is what every reader sees, so every row is matched on it; the email and the
                // phone match only where the reader would be shown them.
                $query->where(static function (Builder $match) use ($like, $phone, $withSuperAdmins, $hidden): void {
                    $match->whereRaw('lower(s.first_name) LIKE ?', [$like])
                        ->orWhereRaw('lower(s.last_name) LIKE ?', [$like])
                        ->orWhere(static function (Builder $contact) use ($like, $phone, $withSuperAdmins, $hidden): void {
                            $contact->where(static fn (Builder $either) => $either->whereRaw('lower(s.email) LIKE ?', [$like])->orWhere('s.phone', 'like', $phone));

                            if (! $withSuperAdmins) {
                                $contact->whereNot($hidden);
                            }
                        });
                });
            }
        };

        $total = $this->staffUsers()->tap($filter)->count();

        // Newest first for a reader who is shown every joining date; by name for anyone else. An
        // admin's joining date is not theirs to see (amendment 46(d)), and a list ordered by that
        // date would tell them anyway: an admin sitting between two colleagues whose dates they
        // do see is bracketed between them (owner, 2026-09-21).
        $rows = $this->rows()->tap($filter)
            ->when(
                $withSuperAdmins,
                static fn (Builder $newest) => $newest->orderByDesc('s.created_at')->orderByDesc('s.id'),
                static fn (Builder $byName) => $byName->orderByRaw('lower(s.first_name), lower(s.last_name)')->orderBy('s.id'),
            )
            ->limit($perPage)
            ->offset((max($page, 1) - 1) * $perPage)
            ->get();

        return [
            'total' => $total,
            'rows' => array_values(array_map($this->toRow(...), $rows->all())),
        ];
    }

    public function superAdmins(?string $search, ?string $status): array
    {
        // Former Super Admins too: they stay out of every other list (amendment 57), so this section
        // is the one place a Super Admin finds them, marked as former.
        $rows = $this->rows()
            ->where('s.was_super_admin', true)
            ->when($status !== null, static fn (Builder $query) => $query->where('s.status', $status))
            ->when($search !== null && trim($search) !== '', static fn (Builder $query) => $query->where(static function (Builder $match) use ($search): void {
                $like = self::like((string) $search);

                $match->whereRaw('lower(s.first_name) LIKE ?', [$like])
                    ->orWhereRaw('lower(s.last_name) LIKE ?', [$like])
                    ->orWhereRaw('lower(s.email) LIKE ?', [$like])
                    ->orWhere('s.phone', 'like', self::like(LatinDigits::of((string) $search)));
            }))
            ->orderByDesc('s.created_at')->orderByDesc('s.id')
            ->get();

        return array_values(array_map($this->toRow(...), $rows->all()));
    }

    public function member(string $staffId): ?array
    {
        if (! Ulids::valid($staffId)) {
            return null;
        }

        $row = $this->rows()->where('s.id', strtolower($staffId))->first();

        return $row instanceof stdClass ? $this->toRow($row) : null;
    }

    public function shell(string $staffId): ?array
    {
        if (! Ulids::valid($staffId)) {
            return null;
        }

        $row = $this->staffUsers()
            ->where('s.id', strtolower($staffId))
            ->first(['s.first_name', 's.last_name', 's.avatar_media_id', 's.locale', 's.is_super_admin', 'r.name->ar as role_name_ar', 'r.name->en as role_name_en']);

        if (! $row instanceof stdClass) {
            return null;
        }

        return [
            'first_name' => (string) $row->first_name,
            'last_name' => (string) $row->last_name,
            'avatar_media_id' => $row->avatar_media_id === null ? null : (string) $row->avatar_media_id,
            'locale' => (string) $row->locale,
            'is_super_admin' => (bool) $row->is_super_admin,
            'role_name_ar' => $row->role_name_ar === null ? null : (string) $row->role_name_ar,
            'role_name_en' => $row->role_name_en === null ? null : (string) $row->role_name_en,
        ];
    }

    public function exceptionsFor(string $staffId): array
    {
        if (! Ulids::valid($staffId)) {
            return [];
        }

        $rows = $this->db->table('access.role_assignment_exceptions as e')
            ->leftJoin('access.role_assignment_exception_stores as s', function ($join): void {
                $join->on('s.staff_user_id', '=', 'e.staff_user_id')->on('s.permission', '=', 'e.permission');
            })
            ->where('e.staff_user_id', strtolower($staffId))
            ->orderBy('e.permission')
            ->get(['e.permission', 's.store_id']);

        $byPermission = [];

        foreach ($rows as $row) {
            $permission = (string) $row->permission;
            $byPermission[$permission] ??= [];

            if ($row->store_id !== null) {
                $byPermission[$permission][] = (string) $row->store_id;
            }
        }

        return $byPermission;
    }

    /**
     * The backslash first: it is PostgreSQL's own escape inside LIKE, so escaping only % and _
     * would let a trailing one swallow the wildcard after it.
     */
    private static function like(string $search): string
    {
        return '%'.str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], mb_strtolower(trim($search))).'%';
    }

    private function staffUsers(): Builder
    {
        return $this->db->table('access.staff_users as s')
            ->leftJoin('access.role_assignments as a', 'a.staff_user_id', '=', 's.id')
            ->leftJoin('access.roles as r', 'r.id', '=', 'a.role_id');
    }

    private function rows(): Builder
    {
        return $this->staffUsers()
            ->select(
                's.id', 's.first_name', 's.last_name', 's.job_title', 's.email', 's.phone', 's.status',
                's.locale', 's.is_super_admin', 's.was_super_admin', 's.created_at', 's.avatar_media_id',
                's.date_of_birth', 's.country', 's.address',
                'a.role_id', 'a.access_level', 'r.level as role_level',
                'r.name as role_name',
            )
            ->selectSub($this->db->table('access.role_assignment_stores as st')
                ->selectRaw("coalesce(json_agg(st.store_id ORDER BY st.store_id), '[]')")
                ->whereColumn('st.staff_user_id', 's.id'), 'stores');
    }

    /**
     * @return array<string, mixed>
     */
    private function toRow(stdClass $row): array
    {
        $name = $row->role_name === null ? [] : json_decode((string) $row->role_name, true, 512, JSON_THROW_ON_ERROR);
        $stores = json_decode((string) $row->stores, true, 512, JSON_THROW_ON_ERROR);

        return [
            'id' => (string) $row->id,
            'first_name' => (string) $row->first_name,
            'last_name' => (string) $row->last_name,
            'job_title' => (string) $row->job_title,
            'email' => (string) $row->email,
            'phone' => $row->phone === null ? null : (string) $row->phone,
            'status' => (string) $row->status,
            'locale' => (string) $row->locale,
            'is_super_admin' => (bool) $row->is_super_admin,
            'was_super_admin' => (bool) $row->was_super_admin,
            'role_id' => $row->role_id === null ? null : (string) $row->role_id,
            'role_level' => $row->role_level === null ? null : (string) $row->role_level,
            'role_name_ar' => is_array($name) && is_string($name['ar'] ?? null) ? $name['ar'] : '',
            'role_name_en' => is_array($name) && is_string($name['en'] ?? null) ? $name['en'] : '',
            'access_level' => $row->access_level === null ? null : (string) $row->access_level,
            'stores' => is_array($stores) ? array_values(array_filter($stores, is_string(...))) : [],
            'joined_at' => (string) $row->created_at,
            'avatar_media_id' => $row->avatar_media_id === null ? null : (string) $row->avatar_media_id,
            'date_of_birth' => (string) $row->date_of_birth,
            'country' => (string) $row->country,
            'address' => $row->address === null ? null : (string) $row->address,
        ];
    }
}
