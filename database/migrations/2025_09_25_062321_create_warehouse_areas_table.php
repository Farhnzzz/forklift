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
        Schema::create('warehouse_areas', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->enum('type', [
                'storage', 'loading', 'production', 'assembly', 
                'quality', 'packaging', 'maintenance', 'office'
            ])->default('storage');
            $table->json('geojson');
            $table->string('color', 7)->default('#3B82F6');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('warehouse_areas');
    }
};
