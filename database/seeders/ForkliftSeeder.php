<?php

namespace Database\Seeders;

use App\Models\Forklift;
use App\Models\ForkliftLocation;
use App\Models\WarehouseArea;
use Illuminate\Database\Seeder;
use Carbon\Carbon;

class ForkliftSeeder extends Seeder
{
    // Updated base coordinates to match WarehouseAreaSeeder
    private $baseLatitude = -7.62720;  // Center of warehouse areas
    private $baseLongitude = 112.81680; // Center of warehouse areas
    
    public function run(): void
    {
        // Create one main forklift
        $forklift = Forklift::create([
            'unit_id' => 'FL-001',
            'gps_device_id' => 'ATL001', // Map to the GPS device
            'operator' => 'Wetan',
            'status' => 'active',
            'current_speed' => 1.25, // Updated to more realistic current speed
            'avg_speed' => 2.1, // Keep reasonable average speed
            'last_active_at' => now(),
        ]);
        
        // Generate 150 tracking points for this forklift
        $trackingData = $this->generateTrackingData(150);
        
        // Create location records for each tracking point
        foreach ($trackingData as $index => $data) {
            $this->createLocationRecord($forklift, $data, $index);
        }
        
        // Update forklift current position to the latest data
        $latestData = end($trackingData);
        $forklift->update([
            'current_latitude' => $latestData['latitude'],
            'current_longitude' => $latestData['longitude'],
            'current_speed' => $latestData['speed'],
            'current_area_id' => $latestData['area_id']
        ]);
        
        echo "Created forklift FL-001 with " . count($trackingData) . " tracking points\n";
    }
    
    /**
     * Generate realistic tracking data points that form a polyline
     */
    private function generateTrackingData(int $numPoints): array
    {
        $trackingData = [];
        $currentTime = Carbon::now()->subHours(5); // Start 5 hours ago
        
        // Create a realistic route that goes through the actual warehouse areas
        $waypoints = $this->generateWaypoints();
        
        $pointIndex = 0;
        for ($waypointIndex = 0; $waypointIndex < count($waypoints) - 1; $waypointIndex++) {
            $startPoint = $waypoints[$waypointIndex];
            $endPoint = $waypoints[$waypointIndex + 1];
            
            // Points per segment
            $segmentPoints = intval($numPoints / (count($waypoints) - 1));
            if ($waypointIndex == count($waypoints) - 2) {
                // Last segment gets remaining points
                $segmentPoints = $numPoints - $pointIndex;
            }
            
            // Generate points between waypoints
            for ($i = 0; $i < $segmentPoints; $i++) {
                $progress = $i / max(1, $segmentPoints - 1);
                
                // Interpolate position
                $latitude = $startPoint['lat'] + ($endPoint['lat'] - $startPoint['lat']) * $progress;
                $longitude = $startPoint['lng'] + ($endPoint['lng'] - $startPoint['lng']) * $progress;
                
                // Add slight random deviation for realistic movement
                $latitude += (rand(-5, 5) / 1000000); // Smaller random offset
                $longitude += (rand(-5, 5) / 1000000);
                
                // Calculate speed and direction
                $speed = $this->calculateRealisticSpeed($i, $segmentPoints, $startPoint['type']);
                $course = $this->calculateCourse($startPoint, $endPoint);
                $direction = $this->getDirection($speed, $course);
                
                // Determine area
                $areaId = $this->determineAreaForLocation($latitude, $longitude);
                
                $trackingData[] = [
                    'latitude' => number_format($latitude, 7),
                    'longitude' => number_format($longitude, 7),
                    'speed' => number_format($speed, 5),
                    'course' => strval($course),
                    'direction' => $direction,
                    'devices_timestamp' => $currentTime->format('Y-m-d H:i:s'),
                    'area_id' => $areaId,
                    'is_stopped' => $speed < 0.1
                ];
                
                // Increment time (3-15 seconds between points)
                $currentTime->addSeconds(rand(3, 15));
                $pointIndex++;
            }
        }
        
        return $trackingData;
    }
    
    /**
     * Generate waypoints based on actual warehouse areas
     */
    private function generateWaypoints(): array
    {
        return [
            // Start in Loading Bay area
            ['lat' => -7.62720, 'lng' => 112.81630, 'type' => 'loading'],
            
            // Move within Loading Bay
            ['lat' => -7.62710, 'lng' => 112.81635, 'type' => 'loading'],
            
            // Transition from Loading Bay to Warehouse A
            ['lat' => -7.62700, 'lng' => 112.81650, 'type' => 'transition'],
            
            // Enter Warehouse A (storage area)
            ['lat' => -7.62700, 'lng' => 112.81670, 'type' => 'storage'],
            
            // Move within Warehouse A
            ['lat' => -7.62710, 'lng' => 112.81690, 'type' => 'storage'],
            
            // Continue in Warehouse A
            ['lat' => -7.62730, 'lng' => 112.81710, 'type' => 'storage'],
            
            // Move to corner of Warehouse A
            ['lat' => -7.62750, 'lng' => 112.81720, 'type' => 'storage'],
            
            // Exit Warehouse A and move outside
            ['lat' => -7.62780, 'lng' => 112.81740, 'type' => 'outside'],
            
            // Move further outside warehouse areas
            ['lat' => -7.62800, 'lng' => 112.81760, 'type' => 'outside'],
            
            // Turn around and head back
            ['lat' => -7.62790, 'lng' => 112.81750, 'type' => 'outside'],
            
            // Re-enter Warehouse A
            ['lat' => -7.62760, 'lng' => 112.81700, 'type' => 'storage'],
            
            // Move through Warehouse A
            ['lat' => -7.62720, 'lng' => 112.81680, 'type' => 'storage'],
            
            // Transition back to Loading Bay
            ['lat' => -7.62710, 'lng' => 112.81645, 'type' => 'transition'],
            
            // Final position in Loading Bay
            ['lat' => -7.62715, 'lng' => 112.81625, 'type' => 'loading']
        ];
    }
    
    /**
     * Calculate realistic speed based on location and movement
     */
    private function calculateRealisticSpeed(int $pointIndex, int $totalPoints, string $areaType): float
    {
        // Base speed varies by area type (increased max to 5 km/h)
        $baseSpeed = match($areaType) {
            'loading' => rand(20, 80) / 100, // 0.20-0.80 km/h (slow in loading)
            'storage' => rand(50, 150) / 100, // 0.50-1.50 km/h (moderate in storage)
            'transition' => rand(100, 250) / 100, // 1.00-2.50 km/h (faster in transition)
            'outside' => rand(200, 500) / 100, // 2.00-5.00 km/h (fastest outside)
            default => rand(10, 100) / 100
        };
        
        // Sometimes stop (realistic for forklift operations)
        if (rand(1, 20) == 1) { // 5% chance to stop
            return rand(0, 5) / 1000; // Almost stopped (0-0.005 km/h)
        }
        
        // Slow down at start and end of segments
        if ($pointIndex < 3 || $pointIndex > $totalPoints - 4) {
            $baseSpeed *= 0.6;
        }
        
        return $baseSpeed;
    }
    
    /**
     * Calculate course/heading between two points
     */
    private function calculateCourse(array $startPoint, array $endPoint): int
    {
        $dLng = deg2rad($endPoint['lng'] - $startPoint['lng']);
        $lat1 = deg2rad($startPoint['lat']);
        $lat2 = deg2rad($endPoint['lat']);
        
        $y = sin($dLng) * cos($lat2);
        $x = cos($lat1) * sin($lat2) - sin($lat1) * cos($lat2) * cos($dLng);
        
        $bearing = rad2deg(atan2($y, $x));
        return intval(($bearing + 360) % 360);
    }
    
    /**
     * Get direction text based on speed and course
     */
    private function getDirection(float $speed, int $course): string
    {
        if ($speed < 0.01) {
            return 'Diam';
        }
        
        // Convert course to direction
        if ($course >= 337.5 || $course < 22.5) return 'Utara';
        if ($course >= 22.5 && $course < 67.5) return 'Timur Laut';
        if ($course >= 67.5 && $course < 112.5) return 'Timur';
        if ($course >= 112.5 && $course < 157.5) return 'Tenggara';
        if ($course >= 157.5 && $course < 202.5) return 'Selatan';
        if ($course >= 202.5 && $course < 247.5) return 'Barat Daya';
        if ($course >= 247.5 && $course < 292.5) return 'Barat';
        if ($course >= 292.5 && $course < 337.5) return 'Barat Laut';
        
        return 'Bergerak';
    }
    
    /**
     * Create location record with area detection
     */
    private function createLocationRecord(Forklift $forklift, array $data, int $sequence): void
    {
        $timestamp = Carbon::parse($data['devices_timestamp']);
        
        ForkliftLocation::create([
            'forklift_id' => $forklift->id,
            'latitude' => floatval($data['latitude']),
            'longitude' => floatval($data['longitude']),
            'speed' => floatval($data['speed']),
            'heading' => intval($data['course']),
            'is_stopped' => $data['is_stopped'],
            'area_id' => $data['area_id'],
            'created_at' => $timestamp->addMinutes($sequence * 2), // 2 minutes apart
            'updated_at' => $timestamp->addMinutes($sequence * 2)
        ]);
    }
    
    /**
     * Determine which warehouse area contains the given coordinates
     */
    private function determineAreaForLocation(float $lat, float $lng): ?int
    {
        $areas = WarehouseArea::all();
        
        foreach ($areas as $area) {
            if ($this->isPointInArea($lat, $lng, $area->geojson)) {
                return $area->id;
            }
        }
        
        return null; // Not in any area
    }
    
    /**
     * Check if a point is inside a polygon using ray casting algorithm
     */
    private function isPointInArea(float $lat, float $lng, ?array $geojson): bool
    {
        if (!$geojson || !isset($geojson['coordinates'][0])) {
            return false;
        }
        
        $inside = false;
        $coordinates = $geojson['coordinates'][0];
        
        for ($i = 0, $j = count($coordinates) - 1; $i < count($coordinates); $j = $i++) {
            $xi = $coordinates[$i][0]; // longitude
            $yi = $coordinates[$i][1]; // latitude
            $xj = $coordinates[$j][0]; // longitude
            $yj = $coordinates[$j][1]; // latitude
            
            if ((($yi > $lat) !== ($yj > $lat)) && 
                ($lng < ($xj - $xi) * ($lat - $yi) / ($yj - $yi) + $xi)) {
                $inside = !$inside;
            }
        }
        
        return $inside;
    }
}