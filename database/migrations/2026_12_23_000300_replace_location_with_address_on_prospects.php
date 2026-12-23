<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Renamed, not dropped: what was typed as the location stays as the address.
        Schema::table('prospects', fn (Blueprint $table) => $table->renameColumn('location', 'address'));

        Schema::table('prospects', function (Blueprint $table) {
            $table->string('area', 150)->nullable()->after('address');
            $table->string('city', 100)->nullable()->after('area');
            $table->string('landmark', 150)->nullable()->after('city');
            $table->string('district', 100)->nullable()->after('landmark');
            $table->string('state', 100)->nullable()->after('district');
            $table->string('pincode', 6)->nullable()->after('state');
        });
    }

    public function down(): void
    {
        Schema::table('prospects', function (Blueprint $table) {
            $table->dropColumn(['area', 'city', 'landmark', 'district', 'state', 'pincode']);
        });

        Schema::table('prospects', fn (Blueprint $table) => $table->renameColumn('address', 'location'));
    }
};
