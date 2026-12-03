<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Remove deprecated founder quote overlay columns from about_pages.
     */
    public function up(): void
    {
        $columns = array_values(array_filter(
            ['founder_quote', 'founder_name'],
            fn (string $column) => Schema::hasColumn('about_pages', $column)
        ));

        if ($columns !== []) {
            Schema::table('about_pages', function (Blueprint $table) use ($columns) {
                $table->dropColumn($columns);
            });
        }
    }

    /**
     * Restore founder quote overlay columns if rolled back.
     */
    public function down(): void
    {
        Schema::table('about_pages', function (Blueprint $table) {
            if (!Schema::hasColumn('about_pages', 'founder_quote')) {
                $table->text('founder_quote')->nullable()->after('hero_image_alt');
            }
            if (!Schema::hasColumn('about_pages', 'founder_name')) {
                $table->string('founder_name')->nullable()->after('founder_quote');
            }
        });
    }
};
