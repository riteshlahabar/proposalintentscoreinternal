<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('smart_pages', fn (Blueprint $table) => $table->text('opportunity')->nullable()->after('proposal_answers'));
    }

    public function down(): void
    {
        Schema::table('smart_pages', fn (Blueprint $table) => $table->dropColumn('opportunity'));
    }
};
