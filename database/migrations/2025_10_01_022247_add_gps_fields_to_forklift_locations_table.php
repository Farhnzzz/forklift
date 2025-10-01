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
        Schema::table('forklift_locations', function (Blueprint $table) {
            $table->timestamp('gps_timestamp')->nullable()->after('is_stopped');
            $table->json('raw_gps_data')->nullable()->after('gps_timestamp');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('forklift_locations', function (Blueprint $table) {
            $table->dropColumn(['gps_timestamp', 'raw_gps_data']);
        });
    }
};
