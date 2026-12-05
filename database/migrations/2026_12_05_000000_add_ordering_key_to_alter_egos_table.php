<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * ordering_key: the AlterEgo's Token word ids, sorted. AlterEgos of the same TargetPattern
     * with the same key are Reorderings of each other (same words, repeated slots swapped).
     * Null until set by expansion or `alter-egos:backfill-ordering-keys`.
     */
    public function up(): void
    {
        Schema::table('alter_egos', function (Blueprint $table) {
            $table->string('ordering_key')->nullable()->after('phrase');
        });
    }

    public function down(): void
    {
        Schema::table('alter_egos', function (Blueprint $table) {
            $table->dropColumn('ordering_key');
        });
    }
};
