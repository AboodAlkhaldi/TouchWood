<?php

declare(strict_types=1);

namespace Modules\Content\Application\Sitemap;

use DateTimeImmutable;

/**
 * Content's own pages a store's sitemap lists (content.md §1.14): its published pages, posts, projects and partners, the blog
 * categories holding a published post, each with its current address per language and its last change - and so
 * whether the blog's, the projects' and the partners' lists have a page at all (H3, H5, changes-2026-12.md §2.3: hidden
 * until something is published).
 */
interface SitemapSources
{
    public const string PAGE = 'page';

    public const string POST = 'post';

    public const string PROJECT = 'project';

    public const string BLOG_CATEGORY = 'blog_category';

    /** A published partner (changes-2026-12.md §2.3): its page, and so the partners' list. */
    public const string PARTNER = 'partner';

    /** A published policy serving the store (flags-2026-11.md S3.1): its current address only, never a past version. */
    public const string POLICY = 'policy';

    /**
     * @return list<array{kind: string, slug_ar: string|null, slug_en: string|null, changed_at: DateTimeImmutable}>
     */
    public function entries(string $storeId): array;
}
