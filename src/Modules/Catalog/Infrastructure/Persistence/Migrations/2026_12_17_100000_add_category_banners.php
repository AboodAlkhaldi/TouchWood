<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
| A banner on top of each category page (changes-2026-12.md §5, catalog.md amendment 50):
|
| - **`categories.banner_*`**: none, or one of two forms - **a photo** (the site writes the slogan and the category's
|   line over it) or **finished artwork, one per language** (it has words, the site writes none). A line is the photo
|   form's only. The files are public media, kept with a RESTRICT key as the category's photo is.
| - **`store_category_banners`**: a store's default banner, one complete form, for a category and its parents with none.
*/

return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            ALTER TABLE catalog.categories
                ADD COLUMN banner_photo_media_id char(26) NULL,
                ADD COLUMN banner_has_words boolean NOT NULL DEFAULT false,
                ADD COLUMN banner_art_ar_media_id char(26) NULL,
                ADD COLUMN banner_art_en_media_id char(26) NULL,
                ADD COLUMN banner_line_ar varchar(120) NULL,
                ADD COLUMN banner_line_en varchar(120) NULL,
                ADD CONSTRAINT categories_banner_photo_media FOREIGN KEY (banner_photo_media_id) REFERENCES platform.media (id) ON DELETE RESTRICT,
                ADD CONSTRAINT categories_banner_art_ar_media FOREIGN KEY (banner_art_ar_media_id) REFERENCES platform.media (id) ON DELETE RESTRICT,
                ADD CONSTRAINT categories_banner_art_en_media FOREIGN KEY (banner_art_en_media_id) REFERENCES platform.media (id) ON DELETE RESTRICT
            SQL);
        DB::statement(<<<'SQL'
            ALTER TABLE catalog.categories ADD CONSTRAINT categories_banner_form CHECK (
                (NOT banner_has_words AND banner_photo_media_id IS NULL AND banner_art_ar_media_id IS NULL AND banner_art_en_media_id IS NULL)
                OR (NOT banner_has_words AND banner_photo_media_id IS NOT NULL AND banner_art_ar_media_id IS NULL AND banner_art_en_media_id IS NULL)
                OR (banner_has_words AND banner_photo_media_id IS NULL AND banner_art_ar_media_id IS NOT NULL AND banner_art_en_media_id IS NOT NULL)
            )
            SQL);
        // A line goes with the photo form only.
        DB::statement('ALTER TABLE catalog.categories ADD CONSTRAINT categories_banner_line CHECK (banner_photo_media_id IS NOT NULL OR (banner_line_ar IS NULL AND banner_line_en IS NULL))');

        DB::statement(<<<'SQL'
            CREATE TABLE catalog.store_category_banners (
                store_id char(26) NOT NULL,
                banner_photo_media_id char(26) NULL,
                banner_has_words boolean NOT NULL DEFAULT false,
                banner_art_ar_media_id char(26) NULL,
                banner_art_en_media_id char(26) NULL,
                created_at timestamptz NULL,
                updated_at timestamptz NULL,
                CONSTRAINT store_category_banners_pkey PRIMARY KEY (store_id),
                CONSTRAINT store_category_banners_store FOREIGN KEY (store_id) REFERENCES platform.stores (id) ON DELETE RESTRICT,
                CONSTRAINT store_category_banners_photo_media FOREIGN KEY (banner_photo_media_id) REFERENCES platform.media (id) ON DELETE RESTRICT,
                CONSTRAINT store_category_banners_art_ar_media FOREIGN KEY (banner_art_ar_media_id) REFERENCES platform.media (id) ON DELETE RESTRICT,
                CONSTRAINT store_category_banners_art_en_media FOREIGN KEY (banner_art_en_media_id) REFERENCES platform.media (id) ON DELETE RESTRICT,
                CONSTRAINT store_category_banners_form CHECK (
                    (NOT banner_has_words AND banner_photo_media_id IS NOT NULL AND banner_art_ar_media_id IS NULL AND banner_art_en_media_id IS NULL)
                    OR (banner_has_words AND banner_photo_media_id IS NULL AND banner_art_ar_media_id IS NOT NULL AND banner_art_en_media_id IS NOT NULL)
                )
            )
            SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS catalog.store_category_banners');
        DB::statement('ALTER TABLE catalog.categories DROP CONSTRAINT IF EXISTS categories_banner_line, DROP CONSTRAINT IF EXISTS categories_banner_form');
        DB::statement(<<<'SQL'
            ALTER TABLE catalog.categories
                DROP COLUMN IF EXISTS banner_photo_media_id, DROP COLUMN IF EXISTS banner_has_words, DROP COLUMN IF EXISTS banner_art_ar_media_id,
                DROP COLUMN IF EXISTS banner_art_en_media_id, DROP COLUMN IF EXISTS banner_line_ar, DROP COLUMN IF EXISTS banner_line_en
            SQL);
    }
};
