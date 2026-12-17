<?php

declare(strict_types=1);

namespace Modules\Platform\Public\Contracts;

use Shared\Domain\ValueObject\StoreId;

/**
 * A short note beside some of a module's settings on the settings page (platform.md §1.3): why a setting that is
 * on cannot do its work in the store shown - Payments' "The gateway is off" beside a way to pay switched on
 * (changes-2026-12.md §1.2 #2). Implemented by the module's SettingsSectionLine, so it is registered with it.
 */
interface SettingNotes
{
    /**
     * The notes, in the language the panel is being read in, by setting key; a setting with none is left out.
     *
     * @param  StoreId|null  $store  the store the page shows; null when it shows none
     * @return array<string, string>
     */
    public function notes(?StoreId $store): array;
}
