<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('forklifts', function (Blueprint $table) {
            $table->string('gps_device_id')->nullable()->after('unit_id');
            $table->index('gps_device_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('forklifts', function (Blueprint $table) {
            $table->dropIndex(['gps_device_id']);
            $table->dropColumn('gps_device_id');
        });
    }
};
