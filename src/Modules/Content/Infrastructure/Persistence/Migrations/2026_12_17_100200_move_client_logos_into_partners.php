<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Content\Application\ContentCache;
use Modules\Content\Domain\Exception\InvalidContentInput;
use Modules\Content\Domain\ValueObject\Slug;

/*
| changes-2026-12.md §2.4 and §10 Q3 (a) (owner, 2026-12-17), content.md §1.13b: the home strip reads the store's
| partners now, so each store's client logos become partners of the kind PARTNER, **published and ticked for the
| strip** in the logos' order, so the strip stays as it was. Each keeps its file and its name (Arabic and English; a
| language missing takes the other's), its link is dropped (a strip logo opens our own partner page), no phone (a
| PARTNER needs none). Each address is made from the name as a saved partner's is, unique in its store and language
| (`-2`, `-3`, ... after one taken; `partner` / `شريك` when the name gives no letters for the language). The logo rows
| are removed once moved: the table stays for `down`.
|
| Idempotent: a moved logo's row is gone, so a second run finds nothing to move. `down` puts back, in each store's
| logos band, the store's partners ticked for the strip in their order (40 at most), file and names, no link, and leaves
| the partners: nothing tells the moved ones from those staff made since, so deleting any is not safe. The partners go
| with their table (2026_12_17_100000's `down`): **a full rollback takes both together**. Rolled back alone and run
| again, `up` makes no partner twice: a logo whose file is already a partner's logo in its store is only taken off the
| band.
*/

return new class extends Migration
{
    public function up(): void
    {
        $logos = DB::table('content.home_section_media as m')->join('content.home_sections as s', 's.id', '=', 'm.section_id')
            ->where('m.slot', 'LOGO')->where('s.type', 'CLIENT_LOGOS')
            ->orderBy('s.store_id')->orderBy('m.position')
            ->get(['s.store_id', 'm.section_id', 'm.position', 'm.media_id', 'm.name_ar', 'm.name_en'])->all();
        $now = Carbon::now('UTC');
        $taken = [];
        $next = [];

        foreach ($logos as $logo) {
            $store = strtolower((string) $logo->store_id);
            $media = strtolower((string) $logo->media_id);

            // Moved before (a rollback of this migration alone, then up again): the partner is there; only the row goes.
            if (DB::table('content.partners')->where('store_id', $store)->where('logo_media', $media)->exists()) {
                DB::table('content.home_section_media')->where('section_id', $logo->section_id)->where('slot', 'LOGO')->where('position', $logo->position)->delete();

                continue;
            }

            $next[$store] ??= (int) DB::table('content.partners')->where('store_id', $store)->max('strip_position') + (DB::table('content.partners')->where('store_id', $store)->exists() ? 1 : 0);
            $nameAr = self::name($logo->name_ar) ?? self::name($logo->name_en) ?? 'شريك';
            $nameEn = self::name($logo->name_en) ?? $nameAr;
            $id = strtolower((string) Str::ulid());

            DB::table('content.partners')->insert([
                'id' => $id,
                'store_id' => $store,
                'kind' => 'PARTNER',
                'status' => 'PUBLISHED',
                'published_at' => $now,
                'logo_media' => $media,
                'phones' => '[]',
                'on_strip' => true,
                'strip_position' => $next[$store]++,
                'version' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            foreach (['ar' => $nameAr, 'en' => $nameEn] as $locale => $name) {
                $slug = self::freeSlug($store, $locale, $name, $taken);
                DB::table('content.partner_translations')->insert([
                    'partner_id' => $id,
                    'locale' => $locale,
                    'store_id' => $store,
                    'title' => $name,
                    'slug' => $slug,
                    'body' => '{"blocks":[]}',
                ]);
                DB::table('content.slug_history')->insert([
                    'id' => strtolower((string) Str::ulid()),
                    'store_id' => $store,
                    'kind' => 'PARTNER',
                    'item_id' => $id,
                    'locale' => $locale,
                    'slug' => $slug,
                    'created_at' => $now,
                ]);
            }

            DB::table('content.home_section_media')->where('section_id', $logo->section_id)->where('slot', 'LOGO')->where('position', $logo->position)->delete();
        }

        // The cached home copies hold the old logos: forgotten once the move is done.
        app(ContentCache::class)->invalidate();
    }

    public function down(): void
    {
        foreach (DB::table('content.home_sections')->where('type', 'CLIENT_LOGOS')->get(['id', 'store_id']) as $section) {
            if (DB::table('content.home_section_media')->where('section_id', $section->id)->where('slot', 'LOGO')->exists()) {
                continue;
            }

            $partners = DB::table('content.partners as p')
                ->join('content.partner_translations as ar', static fn ($text) => $text->on('ar.partner_id', '=', 'p.id')->where('ar.locale', 'ar'))
                ->leftJoin('content.partner_translations as en', static fn ($text) => $text->on('en.partner_id', '=', 'p.id')->where('en.locale', 'en'))
                ->where('p.store_id', $section->store_id)->where('p.on_strip', true)->whereNotNull('p.logo_media')
                ->orderBy('p.strip_position')->orderBy('p.id')->limit(40)
                ->get(['p.logo_media', 'ar.title as name_ar', 'en.title as name_en'])->all();

            foreach (array_values($partners) as $position => $partner) {
                DB::table('content.home_section_media')->insert([
                    'section_id' => $section->id,
                    'slot' => 'LOGO',
                    'position' => $position,
                    'media_id' => $partner->logo_media,
                    'name_ar' => $partner->name_ar,
                    'name_en' => $partner->name_en,
                    'link' => null,
                ]);
            }
        }

        app(ContentCache::class)->invalidate();
    }

    private static function name(mixed $value): ?string
    {
        $name = is_string($value) ? trim($value) : '';

        return $name === '' ? null : mb_substr($name, 0, 100);
    }

    /**
     * The address the name gives, as a saved partner's (`Slug::fromTitle`), with `-2`, `-3`, ... while another partner of
     * the store holds it in that language, now or before.
     *
     * @param  array<string, true>  $taken  this run's, store:locale:slug
     */
    private static function freeSlug(string $store, string $locale, string $name, array &$taken): string
    {
        try {
            $base = Slug::fromTitle("slug_{$locale}", $locale, $name)->value;
        } catch (InvalidContentInput) {
            $base = $locale === 'ar' ? 'شريك' : 'partner';
        }

        $base = mb_substr($base, 0, 190);

        for ($n = 1; ; $n++) {
            $slug = $n === 1 ? $base : "{$base}-{$n}";
            $held = isset($taken["{$store}:{$locale}:{$slug}"])
                || DB::table('content.slug_history')->where('store_id', $store)->where('kind', 'PARTNER')->where('locale', $locale)->where('slug', $slug)->exists();

            if (! $held) {
                $taken["{$store}:{$locale}:{$slug}"] = true;

                return $slug;
            }
        }
    }
};
