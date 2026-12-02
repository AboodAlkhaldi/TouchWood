<?php

declare(strict_types=1);

namespace Modules\B2B\Infrastructure\Eloquent;

use Illuminate\Database\Connection;
use Modules\B2B\Application\Query\ShopLine\CompanyStanding;
use Modules\B2B\Application\Query\ShopLine\CompanyStandings;
use Modules\B2B\Public\Enums\CompanyStatus;
use Shared\Infrastructure\Persistence\Ulids;

/**
 * One round trip, on the account's company row in this store and its open-application index (b2b.md
 * §5.2, amendment 18), because it is asked on every shop page a company account opens.
 */
final readonly class DatabaseCompanyStandings implements CompanyStandings
{
    public function __construct(
        private Connection $db,
    ) {}

    public function of(string $customerId, string $storeId): CompanyStanding
    {
        if (! Ulids::valid($customerId) || ! Ulids::valid($storeId)) {
            return new CompanyStanding(null, null, false);
        }

        $id = strtolower($customerId);
        $store = strtolower($storeId);
        $here = fn () => $this->db->table('b2b.companies')->where('customer_id', $id)->where('home_store_id', $store);

        $row = $this->db->query()
            ->selectSub($here()->select('status'), 'status')
            ->selectSub($here()->select('status_reason'), 'status_reason')
            ->selectRaw("EXISTS (SELECT 1 FROM b2b.applications WHERE customer_id = ? AND store_id = ? AND state = 'DRAFT') AS draft_open", [$id, $store])
            ->selectRaw('EXISTS (SELECT 1 FROM b2b.companies WHERE customer_id = ? AND home_store_id <> ?) AS elsewhere', [$id, $store])
            ->first();

        $status = $row->status ?? null;
        $reason = $row->status_reason ?? null;

        return new CompanyStanding(
            $status === null ? null : CompanyStatus::from((string) $status),
            $reason === null ? null : (string) $reason,
            (bool) ($row->draft_open ?? false),
            (bool) ($row->elsewhere ?? false),
        );
    }
}
