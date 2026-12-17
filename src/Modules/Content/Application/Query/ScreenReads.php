<?php

declare(strict_types=1);

namespace Modules\Content\Application\Query;

use DateTimeImmutable;
use Modules\Content\Domain\Model\BannerPlacement;
use Modules\Content\Domain\Model\DocumentKind;
use Modules\Content\Domain\Model\Publication;

/**
 * The lists Content's screens show (content.md §4.4), read in SQL: each a page of 50 at most, keyset, the reader's
 * store only. What the forms show is read through the repositories.
 */
interface ScreenReads
{
    public const int PAGE = 50;

    /**
     * W3's rows for one placement, in order, and each placement's count.
     *
     * @return array{rows: list<array<string, mixed>>, counts: array<string, int>}
     */
    public function banners(string $storeId, BannerPlacement $placement): array;

    /**
     * W6's rows, newest first.
     *
     * @return list<array<string, mixed>>
     */
    public function popups(string $storeId, ?string $after): array;

    /**
     * W2's smart bars, newest first.
     *
     * @return list<array<string, mixed>>
     */
    public function smartBars(string $storeId): array;

    /**
     * W7-W9's rows of one tab - both states for the blog's posts, which show the state as a column - last changed
     * first, and each tab's count.
     *
     * @return array{rows: list<array<string, mixed>>, counts: array<string, int>}
     */
    public function documents(DocumentKind $kind, string $storeId, ?Publication $tab, ?string $after, ?string $categoryId): array;

    /**
     * Content › Partners' rows (changes-2026-12.md §2.5): every partner of the store in the home strip's order, each
     * with its kind, state, tick, names, countries and logo. One query; a store holds tens of partners, not thousands,
     * so the list is not paged (the builder's pick).
     *
     * @return list<array{id: string, kind: string, status: string, onStrip: bool, nameAr: string, nameEn: string|null, countryAr: string|null, countryEn: string|null, logoMediaId: string|null}>
     */
    public function partners(string $storeId): array;

    /**
     * The store's partners a project may pick (changes-2026-12.md §2.4), by name, in the strip's order, each with its
     * state. One query.
     *
     * @return list<array{id: string, nameAr: string, nameEn: string|null, published: bool}>
     */
    public function partnerChoices(string $storeId): array;

    /**
     * Content › Policies' rows of one tab (flags-2026-11.md S3.7): the policies serving any of these stores (null: every
     * policy), last changed first, each with its kind, the number of its published text, its stores' ids, its titles,
     * when and by whom it was last changed; and each tab's count among the same policies.
     *
     * @param  list<string>|null  $storeIds
     * @return array{rows: list<array{id: string, kind: string, status: string, textVersion: int, version: int, titleAr: string, titleEn: string|null, stores: list<string>, changedAt: string|null, changedBy: string|null}>, counts: array<string, int>}
     */
    public function policies(?array $storeIds, Publication $tab, ?string $after): array;

    /**
     * W8's categories in order, each with how many posts it holds.
     *
     * @return list<array<string, mixed>>
     */
    public function blogCategories(string $storeId): array;

    /**
     * Every link staff typed in the store's Content (§1.1 rule 16), as typed: the footer's, the home page's sections'
     * and logos', banners', the bar's, smart bars' and pop-ups'. Which of them name a page is `LinkMatch`'s question.
     *
     * @return list<array{place: string, id: string, link: string}>
     */
    public function links(string $storeId): array;

    /**
     * W4's rows in a store: the campaigns with a run there, newest first; a tab (`scheduled`, `live`, `ended` - a
     * cancelled run with the ended - or all) names that store's run's state. Each with that run's id, state, moments
     * and notice, every run's id, store and state, and its theme's name; and each tab's count. With `$heldStores`, only
     * the campaigns all of whose runs are in those stores (§1.7 #5: the reader may open them); null for every store.
     *
     * @param  list<string>|null  $heldStores
     * @return array{rows: list<array<string, mixed>>, counts: array<string, int>}
     */
    public function campaigns(string $storeId, ?string $tab, ?string $after, ?array $heldStores = null): array;

    /**
     * W5's rows, newest first: each theme with its stores' moments, as stored, and how many of its parts are filled.
     *
     * @return list<array<string, mixed>>
     */
    public function themes(?string $after): array;

    /**
     * The themes a campaign may link to (§1.7 #7): a draft, or one scheduled with a store's end still to come; newest
     * first, at most 200.
     *
     * @return list<array{id: string, nameAr: string, nameEn: string|null}>
     */
    public function themeChoices(DateTimeImmutable $now): array;

    /**
     * The campaigns linked to a theme, newest first, at most 50 (W5b shows them read-only).
     *
     * @return list<array{id: string, nameAr: string, nameEn: string|null}>
     */
    public function campaignsOfTheme(string $themeId): array;
}
