<?php

declare(strict_types=1);

namespace Modules\Content\Public\Contracts;

/**
 * The tabs other modules add to a dealership's panel page beside its "Page" (changes-2026-12.md §2.5, P8), registered in
 * their service providers, as Access's customer page sections are. Offering a tab is not allowing anything.
 */
interface PartnerPageTabs
{
    /**
     * @param  class-string<PartnerPageTab>  $tab
     *
     * @throws \LogicException for a key used twice, or a class that is not a PartnerPageTab
     */
    public function register(string $key, string $tab): void;

    /**
     * Every tab, in the order registered.
     *
     * @return array<string, class-string<PartnerPageTab>>
     */
    public function all(): array;
}
