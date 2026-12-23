<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            // Same length as users.role, which stores this slug.
            $table->string('slug', 40)->unique();
            $table->json('menus');
            $table->string('status', 20)->default('active');
            $table->timestamps();
        });

        // Admin always has every menu in code (Role::menuKeys), so nothing is listed here.
        $this->insert('Admin', 'admin', [], 'active');
        // The menus a salesperson could open before roles existed.
        $this->insert('Salesperson', 'salesperson', ['prospects', 'smart-links', 'create-smart-link', 'bookings', 'templates'], 'active');

        // Any other value was refused by the portal, so it stays off until an admin
        // chooses its menus and switches it on.
        foreach (DB::table('users')->distinct()->pluck('role') as $slug) {
            if (trim((string) $slug) !== '') {
                $this->insert(ucwords(str_replace(['_', '-'], ' ', $slug)), $slug, [], 'inactive');
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('roles');
    }

    /** Ignores a slug that exists already; MySQL also treats a different letter case as the same slug. */
    private function insert(string $name, string $slug, array $menus, string $status): void
    {
        DB::table('roles')->insertOrIgnore([
            'name' => $name,
            'slug' => $slug,
            'menus' => json_encode($menus),
            'status' => $status,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
};
