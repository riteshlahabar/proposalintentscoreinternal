<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Set only on prospects created through the private API; null on every other one. */
return new class extends Migration
{
    public function up(): void
    {
        $sqlite = Schema::getConnection()->getDriverName() === 'sqlite';

        Schema::table('prospects', function (Blueprint $table) use ($sqlite) {
            // Exact match: MySQL's normal collation would treat "lead-A" and "lead-a" as the same id.
            $column = $table->string('external_id', 100)->nullable()->unique();

            if (! $sqlite) {
                $column->charset('utf8mb4')->collation('utf8mb4_bin');
            }

            // sha256 of the last payload, so a repeated request changes nothing.
            $table->char('external_payload_hash', 64)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('prospects', function (Blueprint $table) {
            $table->dropUnique(['external_id']);
            $table->dropColumn(['external_id', 'external_payload_hash']);
        });
    }
};
