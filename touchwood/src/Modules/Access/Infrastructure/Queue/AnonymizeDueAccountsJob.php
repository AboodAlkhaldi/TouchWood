<?php

declare(strict_types=1);

namespace Modules\Access\Infrastructure\Queue;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Modules\Access\Application\Command\AnonymizeDueAccounts\AnonymizeDueAccounts;
use Modules\Access\Application\Command\AnonymizeDueAccounts\AnonymizeDueAccountsHandler;

/**
 * The daily deletion sweep, queued by the scheduler at 03:00 in Riyadh (AccessServiceProvider).
 * Scheduled work runs as a queued job, so its audit entries say JOB (owner's decision, 2026-09-18).
 * Unique: while one waits or runs, no second one is queued.
 */
final class AnonymizeDueAccountsJob implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    /**
     * One try, as the worker gave it before (platform.md §3: every queued job states its own):
     * tomorrow's run takes up anything this one left.
     */
    public int $tries = 1;

    /**
     * Under the default queue's retry_after (330 s, config/queue.php), so no second worker takes it while it runs; the
     * backlog is swept in batches of 500 within it, and whatever is left waits for the next night (owner, 2026-12-05).
     */
    public int $timeout = 300;

    public int $uniqueFor = 3600;

    public function handle(AnonymizeDueAccountsHandler $handler): void
    {
        $handler->handle(new AnonymizeDueAccounts);
    }
}
