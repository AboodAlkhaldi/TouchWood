<?php

declare(strict_types=1);

namespace Modules\Ops\Application\Command\PruneWrittenMessages;

use Carbon\CarbonImmutable;
use Modules\Ops\Application\Newsletter\NewsletterSignUps;
use Modules\Ops\Application\OpsPermissions;
use Modules\Ops\Domain\Repository\OpsLog;
use Shared\Application\Authorizer;
use Shared\Application\PermissionScope;
use Shared\Application\Unauthorized;

/**
 * **The nightly removal** of what staff wrote and of unconfirmed sign-ups (ops.md §5; owner, 2026-10-28,
 * 2026-11-01): staff messages and notices sent, cancelled or failed keep twelve months; a guest who never
 * confirmed is deleted seven days after signing up - nothing of theirs ever reached the provider. One still
 * waiting or sending is never removed. System maintenance under the reserved `ops.log.prune`, as
 * PruneOpsLog: it audits nothing.
 */
final readonly class PruneWrittenMessagesHandler
{
    /** Reserved: the system's. */
    public const string PERMISSION = OpsPermissions::LOG_PRUNE;

    public const int MONTHS = 12;

    public function __construct(
        private Authorizer $authorizer,
        private OpsLog $log,
    ) {}

    /**
     * @return array{staff_messages: int, notices: int, unconfirmed_guests: int} how many went from each
     *
     * @throws Unauthorized
     */
    public function handle(PruneWrittenMessages $command): array
    {
        $this->authorizer->authorize(self::PERMISSION, PermissionScope::global());

        $now = CarbonImmutable::now();

        return $this->log->pruneWritten(
            $now->subMonthsNoOverflow(self::MONTHS)->toDateTimeImmutable(),
            $now->subDays(NewsletterSignUps::DAYS)->toDateTimeImmutable(),
        );
    }
}
