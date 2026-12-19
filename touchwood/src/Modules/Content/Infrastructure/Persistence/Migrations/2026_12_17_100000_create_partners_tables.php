<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
| changes-2026-12.md §2 (owner, 2026-12-17), content.md §1.13b: a partner of a store - a company we worked with
| (`PARTNER`) or a dealership (`DEALERSHIP`, a label here; its order side is a later part, whose Shipping table keys on
| `content.partners.id`) - published at once, as a project. Its words per language (name 100, country and city 100,
| the address line 200, the opening hours 200), its logo (a public image, RESTRICT; required to publish), optional map
| coordinates (both or neither, in range), 1 to 3 phones in E.164 (a JSON list of strings: no file, so no key is lost;
| at least one for a dealership, the code's rule at Publish), an https website, the home strip's tick and its dragged
| place. Its photos (0-20), products (0-20), categories (0-20, each a RESTRICT key to Catalog's, which Content's
| CatalogUsage names first) and body images are tables of their own, as a project's. The addresses are kept in
| content.slug_history and Translate's unread mark in content.unread_translations, under the kind PARTNER.
*/

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content.partners', function (Blueprint $table) {
            $table->ulid('id');
            $table->ulid('store_id');
            $table->enum('kind', ['PARTNER', 'DEALERSHIP']);
            $table->string('status', 16)->default('DRAFT');
            $table->timestampTz('published_at')->nullable();
            $table->ulid('logo_media')->nullable();
            $table->decimal('latitude', 9, 6)->nullable();
            $table->decimal('longitude', 9, 6)->nullable();
            $table->jsonb('phones')->default('[]');
            $table->text('website')->nullable();
            $table->boolean('on_strip')->default(false);
            $table->integer('strip_position')->default(0);
            $table->ulid('share_media_ar')->nullable();
            $table->ulid('share_media_en')->nullable();
            $table->integer('version')->default(1);
            $table->ulid('created_by')->nullable();
            $table->ulid('updated_by')->nullable();
            $table->timestampTz('created_at');
            $table->timestampTz('updated_at');

            $table->primary('id', 'partners_pkey');
            $table->foreign('store_id', 'partners_store')->references('id')->on('platform.stores')->restrictOnDelete();
            $table->foreign('logo_media', 'partners_logo')->references('id')->on('platform.media')->restrictOnDelete();
            $table->foreign('share_media_ar', 'partners_share_ar')->references('id')->on('platform.media')->restrictOnDelete();
            $table->foreign('share_media_en', 'partners_share_en')->references('id')->on('platform.media')->restrictOnDelete();
            $table->index(['store_id', 'strip_position'], 'partners_order_idx');
            $table->index('logo_media', 'partners_logo_media_idx');
            $table->index('share_media_ar', 'partners_share_media_ar_idx');
            $table->index('share_media_en', 'partners_share_media_en_idx');
        });

        DB::statement(<<<'SQL'
            ALTER TABLE content.partners
                ADD CONSTRAINT partners_status CHECK (status IN ('DRAFT', 'PUBLISHED')),
                ADD CONSTRAINT partners_published CHECK ((status = 'PUBLISHED') = (published_at IS NOT NULL)),
                ADD CONSTRAINT partners_published_logo CHECK (status = 'DRAFT' OR logo_media IS NOT NULL),
                ADD CONSTRAINT partners_version CHECK (version >= 1),
                ADD CONSTRAINT partners_point CHECK ((latitude IS NULL) = (longitude IS NULL) AND (latitude IS NULL OR (latitude BETWEEN -90 AND 90 AND longitude BETWEEN -180 AND 180))),
                ADD CONSTRAINT partners_phones CHECK (jsonb_typeof(phones) = 'array' AND jsonb_array_length(phones) <= 3),
                ADD CONSTRAINT partners_website CHECK (website IS NULL OR (website ~ '^https://[^/?#[:space:]\\]+' AND char_length(website) <= 2000 AND website !~ '[[:space:]\\]')),
                ADD CONSTRAINT partners_strip_position CHECK (strip_position >= 0)
            SQL);

        Schema::create('content.partner_translations', function (Blueprint $table) {
            $table->ulid('partner_id');
            $table->string('locale', 2);
            $table->ulid('store_id');
            $table->string('title', 100);
            $table->string('slug', 200);
            $table->jsonb('body');
            $table->string('seo_title', 70)->nullable();
            $table->string('seo_description', 160)->nullable();
            $table->string('country', 100)->nullable();
            $table->string('city', 100)->nullable();
            $table->string('address', 200)->nullable();
            $table->string('hours', 200)->nullable();

            $table->primary(['partner_id', 'locale'], 'partner_translations_pkey');
            $table->foreign('partner_id', 'pat_partner')->references('id')->on('content.partners')->cascadeOnDelete();
            $table->foreign('store_id', 'pat_store')->references('id')->on('platform.stores')->restrictOnDelete();
            $table->unique(['store_id', 'locale', 'slug'], 'pat_slug_unique');
        });

        DB::statement(<<<'SQL'
            ALTER TABLE content.partner_translations
                ADD CONSTRAINT pat_locale CHECK (locale IN ('ar', 'en')),
                ADD CONSTRAINT pat_title CHECK (char_length(btrim(title)) >= 1),
                ADD CONSTRAINT pat_slug CHECK (char_length(slug) BETWEEN 1 AND 200 AND strpos(slug, '/') = 0),
                ADD CONSTRAINT pat_body CHECK (COALESCE(jsonb_typeof(body -> 'blocks') = 'array', false))
            SQL);

        Schema::create('content.partner_images', function (Blueprint $table) {
            $table->ulid('partner_id');
            $table->string('locale', 2);
            $table->integer('ref');
            $table->ulid('media_id');
            $table->text('alt');

            $table->primary(['partner_id', 'locale', 'ref'], 'partner_images_pkey');
            $table->foreign('partner_id', 'pai_partner')->references('id')->on('content.partners')->cascadeOnDelete();
            $table->foreign('media_id', 'pai_media')->references('id')->on('platform.media')->restrictOnDelete();
            $table->index('media_id', 'pai_media_idx');
        });

        DB::statement('ALTER TABLE content.partner_images ADD CONSTRAINT pai_locale CHECK (locale IN (\'ar\', \'en\')), ADD CONSTRAINT pai_ref CHECK (ref >= 1)');

        Schema::create('content.partner_photos', function (Blueprint $table) {
            $table->ulid('partner_id');
            $table->integer('position');
            $table->ulid('media_id');

            $table->primary(['partner_id', 'position'], 'partner_photos_pkey');
            $table->foreign('partner_id', 'pap_partner')->references('id')->on('content.partners')->cascadeOnDelete();
            $table->foreign('media_id', 'pap_media')->references('id')->on('platform.media')->restrictOnDelete();
            $table->index('media_id', 'pap_media_idx');
        });

        DB::statement('ALTER TABLE content.partner_photos ADD CONSTRAINT pap_position CHECK (position BETWEEN 0 AND 19)');

        Schema::create('content.partner_products', function (Blueprint $table) {
            $table->ulid('partner_id');
            $table->ulid('product_id');
            $table->integer('position');

            $table->primary(['partner_id', 'product_id'], 'partner_products_pkey');
            $table->foreign('partner_id', 'papr_partner')->references('id')->on('content.partners')->cascadeOnDelete();
        });

        DB::statement('ALTER TABLE content.partner_products ADD CONSTRAINT papr_position CHECK (position BETWEEN 0 AND 19)');

        Schema::create('content.partner_categories', function (Blueprint $table) {
            $table->ulid('partner_id');
            $table->ulid('category_id');
            $table->integer('position');

            $table->primary(['partner_id', 'category_id'], 'partner_categories_pkey');
            $table->foreign('partner_id', 'pac_partner')->references('id')->on('content.partners')->cascadeOnDelete();
            $table->foreign('category_id', 'pac_category')->references('id')->on('catalog.categories')->restrictOnDelete();
            $table->index('category_id', 'pac_category_idx');
        });

        DB::statement('ALTER TABLE content.partner_categories ADD CONSTRAINT pac_position CHECK (position BETWEEN 0 AND 19)');

        DB::statement('ALTER TABLE content.slug_history DROP CONSTRAINT slug_history_kind');
        DB::statement("ALTER TABLE content.slug_history ADD CONSTRAINT slug_history_kind CHECK (kind IN ('PAGE', 'POST', 'PROJECT', 'BLOG_CATEGORY', 'CAMPAIGN', 'POLICY', 'PARTNER'))");
        DB::statement('ALTER TABLE content.unread_translations DROP CONSTRAINT unread_translations_kind');
        DB::statement(<<<'SQL'
            ALTER TABLE content.unread_translations
                ADD CONSTRAINT unread_translations_kind CHECK (kind IN ('PAGE', 'POST', 'PROJECT', 'BANNER', 'POPUP', 'HOME_SECTION', 'BAR', 'CAMPAIGN', 'THEME', 'POLICY', 'PARTNER'))
            SQL);
    }

    public function down(): void
    {
        DB::table('content.slug_history')->where('kind', 'PARTNER')->delete();
        DB::table('content.unread_translations')->where('kind', 'PARTNER')->delete();
        DB::statement('ALTER TABLE content.slug_history DROP CONSTRAINT slug_history_kind');
        DB::statement("ALTER TABLE content.slug_history ADD CONSTRAINT slug_history_kind CHECK (kind IN ('PAGE', 'POST', 'PROJECT', 'BLOG_CATEGORY', 'CAMPAIGN', 'POLICY'))");
        DB::statement('ALTER TABLE content.unread_translations DROP CONSTRAINT unread_translations_kind');
        DB::statement(<<<'SQL'
            ALTER TABLE content.unread_translations
                ADD CONSTRAINT unread_translations_kind CHECK (kind IN ('PAGE', 'POST', 'PROJECT', 'BANNER', 'POPUP', 'HOME_SECTION', 'BAR', 'CAMPAIGN', 'THEME', 'POLICY'))
            SQL);

        foreach (['partner_categories', 'partner_products', 'partner_photos', 'partner_images', 'partner_translations', 'partners'] as $table) {
            Schema::dropIfExists("content.{$table}");
        }
    }
};
