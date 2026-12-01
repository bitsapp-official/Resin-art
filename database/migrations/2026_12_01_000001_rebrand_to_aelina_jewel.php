<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $replacements = [
            'SOLITAIRE FINE JEWELS' => 'AELINA JEWEL',
            'SOLITAIRE & FINE JEWELS' => 'AELINA JEWEL',
            'Solitaire Fine Jewels' => 'Aelina Jewel',
            'Solitaire Atelier' => 'Aelina Jewel Atelier',
            'Solitaire Concierge' => 'Aelina Jewel Concierge',
            'solitairefinejewels.com' => 'aelinajewel.com',
            'Certified Natural Solitaires & Fine Gold Jewellery' => 'Luxury That Lasts Forever · Certified Fine Jewellery',
            'Maison Résine Studio' => 'Aelina Jewel Studio',
            'Maison Résine' => 'Aelina Jewel',
            'never display the words "Solitaire"' => 'never display the words "Aelina Jewel"',
        ];

        $replaceText = static function (?string $text) use ($replacements): ?string {
            if ($text === null || $text === '') {
                return $text;
            }
            return str_replace(array_keys($replacements), array_values($replacements), $text);
        };

        if (Schema::hasTable('site_settings')) {
            foreach (DB::table('site_settings')->get() as $row) {
                $newVal = $replaceText($row->value);
                if ($newVal !== $row->value) {
                    DB::table('site_settings')->where('id', $row->id)->update(['value' => $newVal]);
                }
            }
        }

        if (Schema::hasTable('about_pages')) {
            $cols = ['eyebrow', 'hero_title', 'hero_description', 'story_content', 'seo_title', 'seo_description'];
            foreach (DB::table('about_pages')->get() as $row) {
                $updates = [];
                foreach ($cols as $col) {
                    if (property_exists($row, $col) && is_string($row->{$col})) {
                        $newVal = $replaceText($row->{$col});
                        if ($newVal !== $row->{$col}) {
                            $updates[$col] = $newVal;
                        }
                    }
                }
                if ($updates) {
                    DB::table('about_pages')->where('id', $row->id)->update($updates);
                }
            }
        }

        if (Schema::hasTable('about_page_timeline_steps')) {
            foreach (DB::table('about_page_timeline_steps')->get() as $row) {
                $updates = [];
                foreach (['title', 'description'] as $col) {
                    if (property_exists($row, $col) && is_string($row->{$col})) {
                        $newVal = $replaceText($row->{$col});
                        if ($newVal !== $row->{$col}) {
                            $updates[$col] = $newVal;
                        }
                    }
                }
                if ($updates) {
                    DB::table('about_page_timeline_steps')->where('id', $row->id)->update($updates);
                }
            }
        }

        if (Schema::hasTable('contact_page_contents')) {
            foreach (DB::table('contact_page_contents')->get() as $row) {
                $updates = [];
                foreach (['hero_subtitle', 'studio_email'] as $col) {
                    if (property_exists($row, $col) && is_string($row->{$col})) {
                        $newVal = $replaceText($row->{$col});
                        if ($newVal !== $row->{$col}) {
                            $updates[$col] = $newVal;
                        }
                    }
                }
                if ($updates) {
                    DB::table('contact_page_contents')->where('id', $row->id)->update($updates);
                }
            }
        }

        if (Schema::hasTable('policy_pages')) {
            foreach (DB::table('policy_pages')->get() as $row) {
                $updates = [];
                foreach (['hero_label', 'content', 'meta_title', 'meta_description'] as $col) {
                    if (property_exists($row, $col) && is_string($row->{$col})) {
                        $newVal = $replaceText($row->{$col});
                        if ($newVal !== $row->{$col}) {
                            $updates[$col] = $newVal;
                        }
                    }
                }
                if ($updates) {
                    DB::table('policy_pages')->where('id', $row->id)->update($updates);
                }
            }
        }

        if (Schema::hasTable('blog_posts')) {
            foreach (DB::table('blog_posts')->get() as $row) {
                $updates = [];
                foreach (['title', 'content', 'seo_title', 'seo_description'] as $col) {
                    if (property_exists($row, $col) && is_string($row->{$col})) {
                        $newVal = $replaceText($row->{$col});
                        if ($newVal !== $row->{$col}) {
                            $updates[$col] = $newVal;
                        }
                    }
                }
                if ($updates) {
                    DB::table('blog_posts')->where('id', $row->id)->update($updates);
                }
            }
        }

        if (Schema::hasTable('gallery_items')) {
            foreach (DB::table('gallery_items')->get() as $row) {
                if (property_exists($row, 'location') && is_string($row->location)) {
                    $newVal = $replaceText($row->location);
                    if ($newVal !== $row->location) {
                        DB::table('gallery_items')->where('id', $row->id)->update(['location' => $newVal]);
                    }
                }
            }
        }
    }

    public function down(): void
    {
        // One-way brand identity sync migration.
    }
};
