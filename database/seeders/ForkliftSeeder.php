<?php

namespace Database\Seeders;

use App\Models\Forklift;
use Illuminate\Database\Seeder;

class ForkliftSeeder extends Seeder
{
    public function run(): void
    {
        // Create one main forklift
        Forklift::create([
            'unit_id' => 'FL-001',
            'gps_device_id' => 'ATL001', // Map to the GPS device
            'operator' => 'Wetan',
        ]);
        
        echo "Created forklift FL-001\n";
    }
}