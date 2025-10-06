<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class GpsTrackerService
{
    private $baseUrl;
    private $timeout;

    public function __construct()
    {
        $this->baseUrl = 'https://gpstracker.atlasdigitalize.com/api';
        $this->timeout = 30; // 30 seconds timeout
    }

    /**
     * Get GPS data for a specific device using new device endpoint
     */
    public function getDeviceData($deviceId, $startDate = null, $endDate = null)
    {
        try {
            $url = "{$this->baseUrl}/gps-tracks/device/{$deviceId}";
            $params = [];
            
            // Add date filtering if provided
            if ($startDate) {
                $params['start_date'] = $startDate;
            }
            if ($endDate) {
                $params['end_date'] = $endDate;
            }
            
            Log::info("Fetching GPS data from: {$url}", ['params' => $params]);
            
            $response = Http::timeout($this->timeout)
                ->retry(3, 1000) // Retry 3 times with 1 second delay
                ->get($url, $params);

            if ($response->successful()) {
                $data = $response->json();
                Log::info("GPS data received for device {$deviceId}", ['data_count' => is_array($data) ? count($data) : 'unknown']);
                return $data;
            } else {
                Log::error("Failed to fetch GPS data for device {$deviceId}", [
                    'status' => $response->status(),
                    'body' => $response->body(),
                    'url' => $url,
                    'params' => $params
                ]);
                return null;
            }
        } catch (\Exception $e) {
            Log::error("Exception while fetching GPS data for device {$deviceId}: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Get only new GPS data that hasn't been synced yet
     */
    public function getNewDeviceData($deviceId)
    {
        try {
            // Get latest GPS timestamp from database for this device
            $forklift = \App\Models\Forklift::where('gps_device_id', $deviceId)->first();
            $lastSyncedTimestamp = null;
            
            if ($forklift && $forklift->latestLocation) {
                $lastSyncedTimestamp = $forklift->latestLocation->gps_timestamp;
            }

            // Get all GPS data from API
            $allGpsData = $this->getDeviceData($deviceId);
            
            if (!$allGpsData) {
                return null;
            }

            // Filter out data that we already have
            return $this->filterNewGpsData($allGpsData, $lastSyncedTimestamp);
            
        } catch (\Exception $e) {
            Log::error("Exception while fetching new GPS data for device {$deviceId}: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Filter GPS data to only include new records
     */
    private function filterNewGpsData($gpsData, $lastSyncedTimestamp)
    {
        // Handle the actual API response format: {"success":true,"data":[...]}
        $dataArray = [];
        if (isset($gpsData['success']) && $gpsData['success'] && isset($gpsData['data'])) {
            $dataArray = $gpsData['data'];
        } elseif (is_array($gpsData)) {
            $dataArray = $gpsData;
        } else {
            return null;
        }

        if (empty($dataArray)) {
            return null;
        }

        // Get current date in Y-m-d format
        $today = date('Y-m-d');
        $yesterday = date('Y-m-d', strtotime('-1 day'));

        // Filter out data older than yesterday first
        $recentData = array_filter($dataArray, function($record) use ($yesterday, $today) {
            if (!isset($record['created_at'])) {
                return false;
            }
            
            $recordDate = date('Y-m-d', strtotime($record['created_at']));
            return $recordDate >= $yesterday; // Only today and yesterday
        });

        if (empty($recentData)) {
            return null; // No recent data
        }

        // Sort by timestamp (newest first)
        usort($recentData, function($a, $b) {
            $timeA = isset($a['created_at']) ? strtotime($a['created_at']) : 0;
            $timeB = isset($b['created_at']) ? strtotime($b['created_at']) : 0;
            return $timeB - $timeA;
        });

        // Get the absolute latest record from filtered data
        $latestRecord = reset($recentData);
        
        if (!$latestRecord || !isset($latestRecord['created_at'])) {
            return null;
        }

        // If no last synced timestamp, return latest record if it's from today
        if (!$lastSyncedTimestamp) {
            $recordDate = date('Y-m-d', strtotime($latestRecord['created_at']));
            if ($recordDate === $today) {
                return [
                    'success' => true,
                    'data' => [$latestRecord]
                ];
            }
            return null; // Don't sync old data
        }

        // Convert last synced timestamp to comparable format
        $lastSyncedTime = strtotime($lastSyncedTimestamp);
        $latestRecordTime = strtotime($latestRecord['created_at']);

        // Only return if the latest record is newer than what we have AND from today
        if ($latestRecordTime > $lastSyncedTime) {
            $recordDate = date('Y-m-d', strtotime($latestRecord['created_at']));
            if ($recordDate === $today) {
                return [
                    'success' => true,
                    'data' => [$latestRecord]
                ];
            }
        }

        return null; // No new data or data is too old
    }

    /**
     * Get cached GPS data or fetch fresh data
     */
    public function getCachedDeviceData($deviceId, $cacheMinutes = 1)
    {
        $cacheKey = "gps_data_filter_{$deviceId}";
        
        return Cache::remember($cacheKey, now()->addMinutes($cacheMinutes), function () use ($deviceId) {
            return $this->getDeviceData($deviceId);
        });
    }

    /**
     * Get GPS data with date and warehouse filtering
     */
    public function getFilteredDeviceData($deviceId, $startDate = null, $endDate = null, $warehouseId = null)
    {
        try {
            $url = "{$this->baseUrl}/gps-tracks/device/{$deviceId}";
            $params = [];
            
            // Add date filtering if provided
            if ($startDate) {
                $params['start_date'] = $startDate;
            }
            if ($endDate) {
                $params['end_date'] = $endDate;
            }
            
            Log::info("Fetching filtered GPS data from: {$url}", ['params' => $params]);
            
            $response = Http::timeout($this->timeout)
                ->retry(3, 1000)
                ->get($url, $params);

            if ($response->successful()) {
                $data = $response->json();
                
                // Apply warehouse filtering if specified
                if ($warehouseId && isset($data['data']) && is_array($data['data'])) {
                    $data['data'] = $this->filterByWarehouse($data['data'], $warehouseId);
                }
                
                Log::info("Filtered GPS data received for device {$deviceId}", [
                    'data_count' => isset($data['data']) ? count($data['data']) : 'unknown',
                    'warehouse_filter' => $warehouseId,
                    'date_range' => $startDate . ' to ' . $endDate
                ]);
                
                return $data;
            } else {
                Log::error("Failed to fetch filtered GPS data for device {$deviceId}", [
                    'status' => $response->status(),
                    'body' => $response->body(),
                    'url' => $url,
                    'params' => $params
                ]);
                return null;
            }
        } catch (\Exception $e) {
            Log::error("Exception while fetching filtered GPS data for device {$deviceId}: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Filter GPS data by warehouse area
     */
    private function filterByWarehouse($gpsData, $warehouseId)
    {
        if (!$warehouseId || $warehouseId === 'all') {
            return $gpsData;
        }

        // Get warehouse area for filtering
        $warehouseArea = \App\Models\WarehouseArea::find($warehouseId);
        if (!$warehouseArea || !$warehouseArea->geojson) {
            return $gpsData;
        }

        return array_filter($gpsData, function($point) use ($warehouseArea) {
            if (!isset($point['latitude']) || !isset($point['longitude'])) {
                return false;
            }

            // Check if point is within warehouse area
            return $this->isPointInPolygon(
                (float)$point['latitude'],
                (float)$point['longitude'],
                $warehouseArea->geojson
            );
        });
    }

    /**
     * Check if a point is within a polygon
     */
    private function isPointInPolygon($latitude, $longitude, $polygon)
    {
        if ($polygon['type'] !== 'Polygon' || empty($polygon['coordinates'])) {
            return false;
        }

        $x = $longitude;
        $y = $latitude;
        $vertices = $polygon['coordinates'][0]; // First ring (exterior)

        $inside = false;
        $j = count($vertices) - 1;

        for ($i = 0; $i < count($vertices); $i++) {
            $xi = $vertices[$i][0];
            $yi = $vertices[$i][1];
            $xj = $vertices[$j][0];
            $yj = $vertices[$j][1];

            if ((($yi > $y) !== ($yj > $y)) && ($x < ($xj - $xi) * ($y - $yi) / ($yj - $yi) + $xi)) {
                $inside = !$inside;
            }
            $j = $i;
        }

        return $inside;
    }

    /**
     * Transform GPS tracker data to our format
     */
    public function transformGpsData($gpsData, $deviceId)
    {
        if (!$gpsData || empty($gpsData)) {
            return null;
        }

        // Handle the actual API response format: {"success":true,"data":[...]}
        $dataArray = [];
        if (isset($gpsData['success']) && $gpsData['success'] && isset($gpsData['data'])) {
            $dataArray = $gpsData['data'];
        } elseif (is_array($gpsData)) {
            $dataArray = $gpsData;
        } else {
            return null;
        }

        if (empty($dataArray)) {
            return null;
        }

        // Get the latest GPS point (last element in array)
        $latestPoint = end($dataArray);

        // Convert course to heading (course is 0-360 degrees)
        $heading = isset($latestPoint['course']) ? (int)$latestPoint['course'] : 0;

        // Handle timestamp conversion properly
        $timestamp = $latestPoint['created_at'] ?? null;
        if ($timestamp) {
            try {
                // Convert timestamp to proper format, assuming API provides WIB (UTC+7)
                $carbonTimestamp = \Carbon\Carbon::parse($timestamp);
                
                // If timestamp doesn't have timezone info, assume it's WIB (UTC+7)
                if (!$carbonTimestamp->getTimezone() || $carbonTimestamp->getTimezone()->getName() === 'UTC') {
                    $carbonTimestamp = \Carbon\Carbon::parse($timestamp, 'Asia/Jakarta');
                }
                
                // Convert to UTC for database storage
                $timestamp = $carbonTimestamp->utc()->toISOString();
            } catch (\Exception $e) {
                $timestamp = now()->toISOString();
                Log::warning("Failed to parse GPS timestamp for device {$deviceId}: " . $e->getMessage());
            }
        } else {
            $timestamp = now()->toISOString();
        }

        // Transform the data structure based on the actual API response format
        return [
            'device_id' => $deviceId,
            'latitude' => (float)($latestPoint['latitude'] ?? 0),
            'longitude' => (float)($latestPoint['longitude'] ?? 0),
            'speed' => (float)($latestPoint['speed'] ?? 0),
            'heading' => $heading,
            'timestamp' => $timestamp,
            'raw_data' => $latestPoint
        ];
    }

    /**
     * Get all GPS track points for a device (for path tracking)
     */
    public function getDeviceTrackHistory($deviceId, $hours = 24, $startDate = null, $endDate = null)
    {
        try {
            // Use new device endpoint for track history
            $url = "{$this->baseUrl}/gps-tracks/device/{$deviceId}";
            $params = [];
            
            // Add date filtering if provided
            if ($startDate) {
                $params['start_date'] = $startDate;
            }
            if ($endDate) {
                $params['end_date'] = $endDate;
            }
            
            $response = Http::timeout($this->timeout)
                ->retry(3, 1000)
                ->get($url, $params);

            if ($response->successful()) {
                $responseData = $response->json();
                
                // Handle the actual API response format
                $dataArray = [];
                if (isset($responseData['success']) && $responseData['success'] && isset($responseData['data'])) {
                    $dataArray = $responseData['data'];
                } elseif (is_array($responseData)) {
                    $dataArray = $responseData;
                }
                
                // Transform each point in the track history
                $transformedPoints = [];
                if (is_array($dataArray)) {
                    // Filter for recent data only (last 24 hours)
                    $cutoffTime = now()->subHours($hours);
                    
                    foreach ($dataArray as $point) {
                        // Check if point is recent enough
                        if (isset($point['created_at'])) {
                            try {
                                $pointTime = \Carbon\Carbon::parse($point['created_at']);
                                if ($pointTime->lt($cutoffTime)) {
                                    continue; // Skip old data
                                }
                            } catch (\Exception $e) {
                                // Continue if we can't parse the date
                            }
                        }
                        
                        $transformed = $this->transformSingleGpsPoint($point, $deviceId);
                        if ($transformed) {
                            $transformedPoints[] = $transformed;
                        }
                    }
                }
                
                // Sort by timestamp (oldest first for path tracing)
                usort($transformedPoints, function($a, $b) {
                    return strtotime($a['created_at']) - strtotime($b['created_at']);
                });
                
                return $transformedPoints;
            } else {
                Log::error("Failed to fetch GPS track history for device {$deviceId}", [
                    'status' => $response->status()
                ]);
                return [];
            }
        } catch (\Exception $e) {
            Log::error("Exception while fetching GPS track history for device {$deviceId}: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Transform a single GPS point
     */
    private function transformSingleGpsPoint($point, $deviceId)
    {
        return [
            'device_id' => $deviceId,
            'latitude' => (float)($point['latitude'] ?? 0),
            'longitude' => (float)($point['longitude'] ?? 0),
            'speed' => (float)($point['speed'] ?? 0),
            'heading' => (int)($point['course'] ?? 0),
            'timestamp' => $point['created_at'] ?? null,
            'created_at' => isset($point['created_at']) ? 
                \Carbon\Carbon::parse($point['created_at'])->format('Y-m-d H:i:s') : 
                now()->format('Y-m-d H:i:s')
        ];
    }

    /**
     * Check if GPS data is recent (within specified minutes)
     */
    public function isDataRecent($gpsData, $maxAgeMinutes = 5)
    {
        if (!$gpsData || !isset($gpsData['timestamp'])) {
            return false;
        }

        try {
            $timestamp = \Carbon\Carbon::parse($gpsData['timestamp']);
            $now = \Carbon\Carbon::now();
            
            return $now->diffInMinutes($timestamp) <= $maxAgeMinutes;
        } catch (\Exception $e) {
            Log::error("Error parsing GPS timestamp: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Test connection to the new filter endpoint
     */
    public function testConnection($deviceId = 'ATL001')
    {
        try {
            $url = "{$this->baseUrl}/gps-tracks/filter";
            $params = [
                'device_code' => $deviceId,
                'type' => 'weekly'
            ];
            
            Log::info("Testing GPS API connection", ['url' => $url, 'params' => $params]);
            
            $response = Http::timeout(10)
                ->get($url, $params);
            
            $result = [
                'success' => $response->successful(),
                'status_code' => $response->status(),
                'url' => $url,
                'params' => $params,
                'response_size' => strlen($response->body()),
                'has_data' => false,
                'data_count' => 0
            ];
            
            if ($response->successful()) {
                $data = $response->json();
                if (is_array($data)) {
                    $result['has_data'] = !empty($data);
                    $result['data_count'] = count($data);
                } elseif (isset($data['data']) && is_array($data['data'])) {
                    $result['has_data'] = !empty($data['data']);
                    $result['data_count'] = count($data['data']);
                }
            } else {
                $result['error'] = $response->body();
            }
            
            Log::info("GPS API connection test result", $result);
            return $result;
        } catch (\Exception $e) {
            $error = [
                'success' => false,
                'error' => $e->getMessage(),
                'url' => $url ?? 'unknown',
                'params' => $params ?? []
            ];
            
            Log::error("GPS API connection test failed", $error);
            return $error;
        }
    }

    /**
     * Get status based on GPS data
     */
    public function getForkliftStatus($gpsData)
    {
        if (!$gpsData) {
            return 'offline';
        }

        // Check if data is recent (within 5 minutes)
        if (!$this->isDataRecent($gpsData, 5)) {
            return 'offline';
        }

        // Only active status when receiving GPS data
        // Offline status will be determined by time-based check in controller
        return 'active';
    }
}