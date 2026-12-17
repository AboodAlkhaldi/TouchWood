<?php

declare(strict_types=1);

namespace Modules\Content\Infrastructure\Eloquent;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Modules\Content\Application\Sitemap\SitemapSources;
use stdClass;

/**
 * `SitemapSources` in SQL, one query: the store's published pages, posts and projects with their slug in each
 * language, the blog categories that hold a published post, and the policies published in the store (flags-2026-11.md
 * S3.1). A draft is never one.
 */
final readonly class DatabaseSitemapSources implements SitemapSources
{
    public function __construct(
        private ConnectionInterface $db,
    ) {}

    public function entries(string $storeId): array
    {
        $storeId = strtolower($storeId);
        $slug = fn (string $translations, string $key, string $locale): Builder => $this->db->table("content.{$translations}", 't')
            ->select('t.slug')->whereColumn("t.{$key}", 'i.id')->where('t.locale', $locale);
        $documents = fn (string $kind, string $items, string $translations, string $key): Builder => $this->db->table("content.{$items}", 'i')
            ->selectRaw('?::text AS kind, i.id::text AS id', [$kind])
            ->addSelect('i.updated_at')
            ->selectSub($slug($translations, $key, 'ar'), 'slug_ar')
            ->selectSub($slug($translations, $key, 'en'), 'slug_en');

        $categories = $this->db->table('content.blog_categories', 'c')
            ->selectRaw("'".self::BLOG_CATEGORY."' AS kind, c.id::text AS id")
            ->addSelect(['c.updated_at', 'c.slug_ar', 'c.slug_en'])
            ->where('c.store_id', $storeId)
            ->whereExists(fn (Builder $posts) => $posts->from('content.blog_posts', 'p')->whereColumn('p.category_id', 'c.id')->where('p.status', 'PUBLISHED'));

        // A policy serves a list of stores (flags-2026-11.md S3.1): listed in each store it is published in.
        $policies = $documents(self::POLICY, 'policies', 'policy_translations', 'policy_id')
            ->join('content.policy_stores as s', static fn (JoinClause $served) => $served->on('s.policy_id', '=', 'i.id')->where('s.store_id', '=', $storeId))
            ->where('i.status', 'PUBLISHED');

        $published = fn (string $kind, string $items, string $translations, string $key): Builder => $documents($kind, $items, $translations, $key)
            ->where('i.store_id', $storeId)->where('i.status', 'PUBLISHED');

        $rows = $published(self::PAGE, 'pages', 'page_translations', 'page_id')
            ->unionAll($published(self::POST, 'blog_posts', 'blog_post_translations', 'post_id'))
            ->unionAll($published(self::PROJECT, 'projects', 'project_translations', 'project_id'))
            ->unionAll($published(self::PARTNER, 'partners', 'partner_translations', 'partner_id'))
            ->unionAll($categories)
            ->unionAll($policies)
            ->orderBy('kind')->orderBy('id')
            ->get()->all();

        return array_values(array_map(static fn (stdClass $row): array => [
            'kind' => (string) $row->kind,
            'slug_ar' => Rows::text($row->slug_ar),
            'slug_en' => Rows::text($row->slug_en),
            'changed_at' => Rows::moment($row->updated_at) ?? throw new \LogicException('An item has its moment.'),
        ], $rows));
    }
}
