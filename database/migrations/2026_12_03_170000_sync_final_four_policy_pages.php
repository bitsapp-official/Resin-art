<?php

use App\Models\PolicyPage;
use Database\Seeders\PolicyPageSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sync the final 4 canonical policy pages and remove deprecated warranty page if present.
     */
    public function up(): void
    {
        if (Schema::hasTable('policy_pages')) {
            PolicyPage::where('slug', 'warranty')->delete();
            (new PolicyPageSeeder())->run();
        }
    }

    public function down(): void
    {
        // Preserve policy pages on rollback.
    }
};
