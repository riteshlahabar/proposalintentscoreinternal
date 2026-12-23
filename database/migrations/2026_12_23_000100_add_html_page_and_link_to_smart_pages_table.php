<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('smart_pages', function (Blueprint $table) {
            $table->string('html_path')->nullable()->after('cta_type');
            $table->string('link_url', 500)->nullable()->after('html_path');
            $table->boolean('link_embeddable')->default(false)->after('link_url');
        });
    }

    public function down(): void
    {
        Schema::table('smart_pages', function (Blueprint $table) {
            $table->dropColumn(['html_path', 'link_url', 'link_embeddable']);
        });
    }
};
