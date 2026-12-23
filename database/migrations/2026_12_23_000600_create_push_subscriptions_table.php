<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('push_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('endpoint');
            // sha256 of the endpoint: MySQL cannot put a unique index on the full address.
            $table->char('endpoint_hash', 64)->unique();
            $table->string('p256dh', 120);
            $table->string('auth', 40);
            $table->string('content_encoding', 20);
            $table->timestamps();
        });

        Schema::table('smart_links', function (Blueprint $table) {
            // Last time the client did anything on the page; decides when a visit is new.
            $table->timestamp('client_active_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('smart_links', fn (Blueprint $table) => $table->dropColumn('client_active_at'));
        Schema::dropIfExists('push_subscriptions');
    }
};
