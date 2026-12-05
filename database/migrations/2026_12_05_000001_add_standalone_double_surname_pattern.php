<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Add the standalone double-barrelled surname Pattern ("Tuna-Niece") to existing Pattern
     * catalogs. Fresh databases get it from resources/patterns/patterns.json. Existing Targets
     * pick it up on their next Target search.
     */
    public function up(): void
    {
        // An empty catalog is a fresh database: the seeder adds every Pattern, this one included.
        if (DB::table('patterns')->doesntExist() || DB::table('patterns')->where('template', '{surname:2}')->exists()) {
            return;
        }

        DB::table('patterns')->insert([
            'template' => '{surname:2}',
            'popularity_rank' => 31, // right after the 30 standard Patterns
            'pattern_type' => 'standard',
            'min_total_length' => 4,
            'forename_count' => 0,
            'surname_count' => 2,
            'has_title' => false,
            'has_initials' => false,
            'has_prefix' => false,
            'has_suffix' => false,
            'has_honorific' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('patterns')->where('template', '{surname:2}')->delete();
    }
};
