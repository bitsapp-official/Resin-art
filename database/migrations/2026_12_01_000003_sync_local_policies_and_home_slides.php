<?php

use Database\Seeders\PolicyPageSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('policy_pages')) {
            (new PolicyPageSeeder())->run();
        }

        if (Schema::hasTable('home_slides')) {
            $slides = [
                [
                    'sort_order'  => 1,
                    'tag'         => '100% CERTIFIED NATURAL DIAMONDS',
                    'title'       => 'The eternal brilliance of solitaires.',
                    'description' => 'Certified natural diamond engagement rings, solitaires, and hallmarked fine gold jewellery crafted for timeless elegance.',
                    'image'       => 'hero/jewellery_solitaire_banner.jpg',
                    'badge_title' => 'Forever Yours · 2.83ct Solitaire',
                    'badge_sub'   => '18KT Gold · Certified Natural Diamond',
                    'link'        => '/shop',
                    'is_active'   => true,
                ],
                [
                    'sort_order'  => 2,
                    'tag'         => 'FINE JEWELLERY & PENDANT NECKLACES',
                    'title'       => 'Where fine gold meets radiant diamonds.',
                    'description' => 'Meticulously designed diamond necklaces and bespoke fine jewellery pieces with transparent certification.',
                    'image'       => 'hero/jewellery_necklace_banner.jpg',
                    'badge_title' => 'Natural Diamond Pendant Necklace',
                    'badge_sub'   => '14KT · 18KT · 22KT Gold',
                    'link'        => '/shop',
                    'is_active'   => true,
                ],
                [
                    'sort_order'  => 3,
                    'tag'         => 'BESPOKE JEWELLERY & BULK ORDERS',
                    'title'       => 'Crafted for your signature elegance.',
                    'description' => 'Custom solitaire sourcing, bespoke engagement rings, and wholesale B2B inquiries with dedicated concierge support.',
                    'image'       => 'hero/jewellery_solitaire_banner.jpg',
                    'badge_title' => 'Bespoke Concierge & Bulk Orders',
                    'badge_sub'   => 'Direct WhatsApp Consultation',
                    'link'        => '/custom',
                    'is_active'   => true,
                ],
            ];

            DB::transaction(function () use ($slides) {
                $now = now();
                $keepIds = [];

                foreach ($slides as $slide) {
                    $existing = DB::table('home_slides')
                        ->where('sort_order', $slide['sort_order'])
                        ->orderBy('id')
                        ->first();

                    if ($existing) {
                        DB::table('home_slides')
                            ->where('id', $existing->id)
                            ->update(array_merge($slide, ['updated_at' => $now]));
                        $keepIds[] = $existing->id;
                    } else {
                        $keepIds[] = DB::table('home_slides')->insertGetId(array_merge($slide, [
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]));
                    }
                }

                // Remove duplicate/stale slides so live homepage slider mirrors local slides cleanly
                DB::table('home_slides')->whereNotIn('id', $keepIds)->delete();
            });
        }
    }

    public function down(): void
    {
        // One-way content & slider sync migration; does not delete policies or slides on rollback.
    }
};

