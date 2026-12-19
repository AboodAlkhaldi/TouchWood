<?php

declare(strict_types=1);

namespace Modules\Content\Application\Partners;

use LogicException;
use Modules\Content\Public\Contracts\PartnerPageTab;
use Modules\Content\Public\Contracts\PartnerPageTabs;

/** The tabs other modules add to a dealership's panel page (P8), kept for the request; registered once, at boot. */
final class InMemoryPartnerPageTabs implements PartnerPageTabs
{
    /** @var array<string, class-string<PartnerPageTab>> */
    private array $tabs = [];

    public function register(string $key, string $tab): void
    {
        if (isset($this->tabs[$key]) || $key === 'page') {
            throw new LogicException("The partner page tab \"{$key}\" is taken.");
        }

        if (! is_subclass_of($tab, PartnerPageTab::class)) {
            throw new LogicException("{$tab} is not a PartnerPageTab.");
        }

        $this->tabs[$key] = $tab;
    }

    public function all(): array
    {
        return $this->tabs;
    }
}
