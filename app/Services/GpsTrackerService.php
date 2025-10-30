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
        $this->timeout = 120; // 120 seconds timeout (increased for slow connections)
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
            
            // Use sink option to stream response to avoid memory issues
            // Also increase timeout for large responses
            $response = Http::timeout(120) // Increase timeout to 120 seconds
                ->connectTimeout(60) // Connection timeout 60 seconds
                ->withOptions([
                    'stream' => false, // Disable streaming for now but keep response size manageable
                    'verify' => false, // Disable SSL verification if needed
                    'http_errors' => false, // Don't throw on HTTP errors
                ])
                ->retry(3, 3000) // Retry 3 times with 3 second delay
                ->get($url, $params);

            if ($response->successful()) {
                $data = $response->json();
                
                // Log response size for monitoring
                $dataCount = 0;
                if (isset($data['data']) && is_array($data['data'])) {
                    $dataCount = count($data['data']);
                    
                    // Warning if response is very large
                    if ($dataCount > 5000) {
                        Log::warning("Large GPS response received", [
                            'device_id' => $deviceId,
                            'record_count' => $dataCount,
                            'suggestion' => 'Consider using smaller time ranges'
                        ]);
                        
                        // Limit to prevent memory issues - only take most recent 5000 records
                        $data['data'] = array_slice($data['data'], -5000);
                        Log::warning("Response truncated to 5000 most recent records to prevent memory issues");
                    }
                }
                
                Log::info("GPS data received for device {$deviceId}", [
                    'data_count' => $dataCount,
                    'memory_usage' => round(memory_get_usage() / 1024 / 1024, 2) . ' MB'
                ]);
                
                return $data;
            } else {
                Log::error("Failed to fetch GPS data for device {$deviceId}", [
                    'status' => $response->status(),
                    'body' => substr($response->body(), 0, 500), // Limit log size
                    'url' => $url,
                    'params' => $params
                ]);
                return null;
            }
        } catch (\Exception $e) {
            Log::error("Exception while fetching GPS data for device {$deviceId}: " . $e->getMessage(), [
                'memory_usage' => round(memory_get_usage() / 1024 / 1024, 2) . ' MB',
                'memory_peak' => round(memory_get_peak_usage() / 1024 / 1024, 2) . ' MB'
            ]);
            return null;
        }
    }

    /**
     * Get only new GPS data that hasn't been synced yet (optimized version with backlog detection)
     */
    public function getNewDeviceData($deviceId, $maxBacklogHours = 24)
    {
        try {
            // Get latest GPS timestamp from database for this device
            $forklift = \App\Models\Forklift::where('gps_device_id', $deviceId)->first();
            $lastSyncedTimestamp = null;

            if ($forklift && $forklift->latestLocation) {
                $lastSyncedTimestamp = $forklift->latestLocation->gps_timestamp;
            }

            // Calculate time window for API call
            $startTime = null;
            if ($lastSyncedTimestamp) {
                $lastSyncTime = \Carbon\Carbon::parse($lastSyncedTimestamp);
                $now = now();
                
                // Detect potential backlog - if last sync is more than 15 minutes ago
                $minutesSinceLastSync = $lastSyncTime->diffInMinutes($now);
                
                if ($minutesSinceLastSync > 15) {
                    // Possible backlog detected - fetch wider time range but with reasonable limit
                    Log::warning("Potential GPS data backlog detected for device {$deviceId}", [
                        'last_sync' => $lastSyncedTimestamp,
                        'minutes_since_last_sync' => $minutesSinceLastSync
                    ]);
                    
                    // Limit backlog fetch to prevent memory issues
                    // Cap at 2 hours for continuous sync to avoid overwhelming memory
                    $maxSafeBacklogHours = min($maxBacklogHours, 2);
                    $maxBacklogTime = $now->copy()->subHours($maxSafeBacklogHours);
                    $startTime = $lastSyncTime->isBefore($maxBacklogTime) ? $maxBacklogTime : $lastSyncTime->subMinutes(5);
                    
                    Log::info("Fetching limited backlog", [
                        'time_range' => $startTime->diffForHumans($now),
                        'max_safe_hours' => $maxSafeBacklogHours
                    ]);
                } else {
                    // Normal operation - get data from 5 minutes before last sync
                    $startTime = $lastSyncTime->subMinutes(5);
                }
            } else {
                // First time sync - get last 30 minutes of data only
                $startTime = now()->subMinutes(30);
            }

            $endTime = now()->addMinutes(5); // Include some future data in case of time sync issues

            Log::info("Fetching GPS data with backlog detection", [
                'device_id' => $deviceId,
                'start_time' => $startTime->format('Y-m-d H:i:s'),
                'end_time' => $endTime->format('Y-m-d H:i:s'),
                'time_range_hours' => round($startTime->diffInMinutes($endTime) / 60, 2)
            ]);

            // Get GPS data from API with time filtering
            $gpsData = $this->getDeviceData(
                $deviceId,
                $startTime->format('Y-m-d H:i:s'),
                $endTime->format('Y-m-d H:i:s')
            );

            if (!$gpsData) {
                return null;
            }

            // Filter out data that we already have and return only new data
            return $this->filterNewGpsData($gpsData, $lastSyncedTimestamp);

        } catch (\Exception $e) {
            Log::error("Exception while fetching new GPS data for device {$deviceId}: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Get backlog GPS data for a specific time range
     * Useful for recovering missed data when device was offline
     */
    public function getBacklogData($deviceId, $startTime, $endTime)
    {
        try {
            Log::info("Fetching backlog GPS data", [
                'device_id' => $deviceId,
                'start_time' => $startTime,
                'end_time' => $endTime
            ]);

            // Get GPS data from API
            $gpsData = $this->getDeviceData(
                $deviceId,
                $startTime,
                $endTime
            );

            if (!$gpsData) {
                return null;
            }

            // Get forklift's last synced timestamp for filtering
            $forklift = \App\Models\Forklift::where('gps_device_id', $deviceId)->first();
            $lastSyncedTimestamp = null;

            if ($forklift && $forklift->latestLocation) {
                $lastSyncedTimestamp = $forklift->latestLocation->gps_timestamp;
            }

            // Filter and return only new data
            return $this->filterNewGpsData($gpsData, $lastSyncedTimestamp);

        } catch (\Exception $e) {
            Log::error("Exception while fetching backlog GPS data for device {$deviceId}: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Detect if there's a data gap that needs backlog recovery
     * Returns array with gap info or null if no significant gap
     */
    public function detectDataGap($deviceId, $thresholdMinutes = 15)
    {
        try {
            $forklift = \App\Models\Forklift::where('gps_device_id', $deviceId)->first();
            
            if (!$forklift || !$forklift->latestLocation) {
                return null;
            }

            $lastSyncTime = \Carbon\Carbon::parse($forklift->latestLocation->gps_timestamp);
            $now = now();
            $minutesSinceLastSync = $lastSyncTime->diffInMinutes($now);

            if ($minutesSinceLastSync > $thresholdMinutes) {
                return [
                    'has_gap' => true,
                    'gap_minutes' => $minutesSinceLastSync,
                    'last_sync' => $lastSyncTime->format('Y-m-d H:i:s'),
                    'current_time' => $now->format('Y-m-d H:i:s'),
                    'device_id' => $deviceId
                ];
            }

            return null;

        } catch (\Exception $e) {
            Log::error("Exception while detecting data gap for device {$deviceId}: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Optimized filter for new GPS data (using devices_timestamp)
     * Now works with pre-filtered data from API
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

        $lastSyncedTime = $lastSyncedTimestamp ? strtotime($lastSyncedTimestamp) : 0;
        $newRecords = [];

        // Filter records that are newer than last sync
        foreach ($dataArray as $record) {
            if (!isset($record['devices_timestamp'])) {
                continue;
            }

            $recordTimestamp = strtotime($record['devices_timestamp']);
            if ($recordTimestamp === false) {
                continue;
            }

            // Only include records newer than last sync
            if ($recordTimestamp > $lastSyncedTime) {
                $newRecords[] = $record;
            }
        }

        if (empty($newRecords)) {
            return null;
        }

        // Sort by timestamp ascending (oldest first for sequential processing)
        usort($newRecords, function($a, $b) {
            return strtotime($a['devices_timestamp']) - strtotime($b['devices_timestamp']);
        });

        return [
            'success' => true,
            'data' => $newRecords
        ];
    }

    /**
     * Get cached GPS data or fetch fresh data (optimized caching)
     */
    public function getCachedDeviceData($deviceId, $cacheMinutes = 1)
    {
        $cacheKey = "gps_data_filter_{$deviceId}";
        
        return Cache::remember($cacheKey, now()->addMinutes($cacheMinutes), function () use ($deviceId) {
            return $this->getDeviceData($deviceId);
        });
    }

    /**
     * Get cached filtered data with smart invalidation and performance optimization
     */
    public function getCachedFilteredData($deviceId, $startDate = null, $endDate = null, $warehouseId = null, $cacheMinutes = null)
    {
        // Smart cache duration based on data type
        if ($cacheMinutes === null) {
            $cacheMinutes = $this->getSuggestedCacheTime($startDate, $endDate);
        }
        
        // Create cache key based on all parameters
        $paramHash = md5(serialize([$deviceId, $startDate, $endDate, $warehouseId]));
        $cacheKey = "gps_filtered_{$paramHash}";
        
        return Cache::remember($cacheKey, now()->addMinutes($cacheMinutes), function () use ($deviceId, $startDate, $endDate, $warehouseId) {
            return $this->getFilteredDeviceData($deviceId, $startDate, $endDate, $warehouseId);
        });
    }

    /**
     * Fast method for getting recent data without heavy filtering
     */
    public function getRecentFilteredData($deviceId, $hours = 24, $warehouseId = null)
    {
        $cacheKey = "gps_recent_{$deviceId}_{$hours}_{$warehouseId}";
        
        return Cache::remember($cacheKey, now()->addMinutes(2), function () use ($deviceId, $hours, $warehouseId) {
            $startDate = date('Y-m-d H:i:s', time() - ($hours * 3600));
            $endDate = date('Y-m-d H:i:s');
            
            // Use optimized method for recent data
            return $this->getFilteredDeviceData($deviceId, $startDate, $endDate, $warehouseId);
        });
    }

    /**
     * Clear cache for specific device
     */
    public function clearDeviceCache($deviceId)
    {
        $patterns = [
            "gps_data_filter_{$deviceId}",
            "gps_filtered_*" // Clear all filtered cache
        ];
        
        foreach ($patterns as $pattern) {
            if (strpos($pattern, '*') !== false) {
                // For wildcard patterns, we'd need a more sophisticated cache clearing
                // For now, just log the intention
                Log::info("Would clear cache pattern: {$pattern}");
            } else {
                Cache::forget($pattern);
            }
        }
    }

    /**
     * Get GPS data with optimized date and warehouse filtering (using devices_timestamp)
     */
    public function getFilteredDeviceData($deviceId, $startDate = null, $endDate = null, $warehouseId = null)
    {
        $startTime = microtime(true);
        
        try {
            $url = "{$this->baseUrl}/gps-tracks/device/{$deviceId}";
            $params = [];
            
            // Validate input parameters
            if ($startDate && !strtotime($startDate)) {
                Log::warning("Invalid start date format", ['start_date' => $startDate]);
                $startDate = null;
            }
            if ($endDate && !strtotime($endDate)) {
                Log::warning("Invalid end date format", ['end_date' => $endDate]);
                $endDate = null;
            }
            
            // Don't add date filtering to API params - we'll filter manually for better control
            // This prevents the API from pre-filtering incorrectly
            
            Log::info("Fetching GPS data for filtering", [
                'device_id' => $deviceId,
                'start_date' => $startDate, 
                'end_date' => $endDate, 
                'warehouse_id' => $warehouseId
            ]);
            
            $response = Http::timeout($this->timeout)
                ->retry(3, 1000)
                ->get($url, $params);

            if ($response->successful()) {
                $data = $response->json();
                $originalCount = 0;
                
                if (isset($data['data']) && is_array($data['data'])) {
                    $originalCount = count($data['data']);
                    
                    // Apply our custom filtering
                    $filteredData = $this->applyOptimizedFiltering(
                        $data['data'], 
                        $startDate, 
                        $endDate, 
                        $warehouseId
                    );
                    
                    $data['data'] = $filteredData;
                } else {
                    Log::warning("Unexpected API response format", ['response' => $data]);
                    $data = ['data' => []];
                }
                
                $endTime = microtime(true);
                $processingTime = round(($endTime - $startTime) * 1000, 2);
                
                Log::info("GPS data filtering completed", [
                    'device_id' => $deviceId,
                    'original_count' => $originalCount,
                    'filtered_count' => count($data['data']),
                    'warehouse_filter' => $warehouseId,
                    'date_range' => ($startDate && $endDate) ? "{$startDate} to {$endDate}" : 'none',
                    'processing_time_ms' => $processingTime
                ]);
                
                return $data;
            } else {
                Log::error("Failed to fetch GPS data for filtering", [
                    'device_id' => $deviceId,
                    'status' => $response->status(),
                    'body' => substr($response->body(), 0, 500), // Limit log size
                    'url' => $url
                ]);
                return ['data' => []];
            }
        } catch (\Exception $e) {
            Log::error("Exception while fetching filtered GPS data", [
                'device_id' => $deviceId, 
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return ['data' => []];
        }
    }

    /**
     * Apply optimized combined filtering (date + warehouse + sorting) - Fixed version
     */
    private function applyOptimizedFiltering($gpsData, $startDate = null, $endDate = null, $warehouseId = null)
    {
        if (empty($gpsData)) {
            return $gpsData;
        }

        // Reduced logging for better performance
        if (config('app.debug')) {
            Log::info("Starting filtering", [
                'total_records' => count($gpsData), 
                'start_date' => $startDate, 
                'end_date' => $endDate, 
                'warehouse_id' => $warehouseId
            ]);
        }

        // Step 1: Apply date filtering first (most selective filter)
        $dateFiltered = $this->applyDateFilter($gpsData, $startDate, $endDate);
        
        // Step 2: Apply warehouse filtering if needed
        $warehouseFiltered = $this->applyWarehouseFilter($dateFiltered, $warehouseId);
        
        if (config('app.debug')) {
            Log::info("Filtering completed", [
                'date_filtered' => count($dateFiltered),
                'warehouse_filtered' => count($warehouseFiltered)
            ]);
        }

        // Step 3: Sort by devices_timestamp (newest first)
        if (!empty($warehouseFiltered)) {
            $this->sortByDeviceTimestamp($warehouseFiltered);
        }

        return $warehouseFiltered;
    }

    /**
     * Apply date filtering only
     */
    private function applyDateFilter($gpsData, $startDate = null, $endDate = null)
    {
        // If no date filter, return all data
        if (!$startDate && !$endDate) {
            return $gpsData;
        }

        $startTimestamp = $startDate ? strtotime($startDate . ' 00:00:00') : null;
        $endTimestamp = $endDate ? strtotime($endDate . ' 23:59:59') : null;

        $filtered = [];
        foreach ($gpsData as $record) {
            if (!isset($record['devices_timestamp'])) {
                continue;
            }

            $recordTimestamp = strtotime($record['devices_timestamp']);
            if ($recordTimestamp === false) {
                continue;
            }

            // Check date range
            if ($startTimestamp && $recordTimestamp < $startTimestamp) {
                continue;
            }
            
            if ($endTimestamp && $recordTimestamp > $endTimestamp) {
                continue;
            }

            $filtered[] = $record;
        }

        return $filtered;
    }

    /**
     * Apply warehouse filtering with caching and optimizations
     */
    private function applyWarehouseFilter($gpsData, $warehouseId)
    {
        // If no warehouse filter or 'all', return data as is
        if (!$warehouseId || $warehouseId === 'all' || $warehouseId === '') {
            return $gpsData;
        }

        // Cache warehouse data to avoid repeated DB queries
        static $warehouseCache = [];
        
        if (!isset($warehouseCache[$warehouseId])) {
            try {
                $warehouseArea = \App\Models\WarehouseArea::find($warehouseId);
                if (!$warehouseArea || !$warehouseArea->geojson || empty($warehouseArea->geojson)) {
                    $warehouseCache[$warehouseId] = null;
                    return $gpsData; // Return unfiltered data
                }
                
                $warehouseCache[$warehouseId] = [
                    'name' => $warehouseArea->name,
                    'polygon' => $warehouseArea->geojson,
                    'bounds' => $this->calculatePolygonBounds($warehouseArea->geojson['coordinates'][0] ?? [])
                ];
            } catch (\Exception $e) {
                Log::error("Error loading warehouse area", ['warehouse_id' => $warehouseId, 'error' => $e->getMessage()]);
                $warehouseCache[$warehouseId] = null;
                return $gpsData;
            }
        }
        
        $warehouseData = $warehouseCache[$warehouseId];
        if (!$warehouseData) {
            return $gpsData;
        }

        // Pre-filter by bounds for better performance
        $bounds = $warehouseData['bounds'];
        $polygon = $warehouseData['polygon'];
        
        $filtered = [];
        foreach ($gpsData as $record) {
            if (!isset($record['latitude'], $record['longitude'])) {
                continue;
            }

            $lat = (float)$record['latitude'];
            $lng = (float)$record['longitude'];

            // Quick bounds check first
            if ($lat < $bounds['minLat'] || $lat > $bounds['maxLat'] || 
                $lng < $bounds['minLng'] || $lng > $bounds['maxLng']) {
                continue;
            }

            // Precise polygon check only for points within bounds
            if ($this->isPointInPolygonFast($lat, $lng, $polygon)) {
                $filtered[] = $record;
            }
        }

        return $filtered;
    }

    /**
     * Fast point-in-polygon check with better bounds handling
     */
    private function isPointInPolygonFast($latitude, $longitude, $polygon)
    {
        if ($polygon['type'] !== 'Polygon' || empty($polygon['coordinates'])) {
            return false;
        }

        $vertices = $polygon['coordinates'][0]; // First ring (exterior)
        if (count($vertices) < 4) {
            return false; // Invalid polygon
        }

        // Quick bounds check
        $bounds = $this->calculatePolygonBounds($vertices);
        if ($latitude < $bounds['minLat'] || $latitude > $bounds['maxLat'] || 
            $longitude < $bounds['minLng'] || $longitude > $bounds['maxLng']) {
            return false;
        }

        // Ray casting algorithm
        $inside = false;
        $j = count($vertices) - 1;

        for ($i = 0; $i < count($vertices); $i++) {
            $xi = (float)$vertices[$i][0];
            $yi = (float)$vertices[$i][1];
            $xj = (float)$vertices[$j][0];
            $yj = (float)$vertices[$j][1];

            if ((($yi > $latitude) !== ($yj > $latitude)) && 
                ($longitude < ($xj - $xi) * ($latitude - $yi) / ($yj - $yi) + $xi)) {
                $inside = !$inside;
            }
            $j = $i;
        }

        return $inside;
    }

    /**
     * Calculate polygon bounds for quick filtering
     */
    private function calculatePolygonBounds($vertices)
    {
        if (empty($vertices) || count($vertices) < 1) {
            return ['minLat' => 0, 'maxLat' => 0, 'minLng' => 0, 'maxLng' => 0];
        }

        static $boundsCache = [];
        $cacheKey = md5(serialize($vertices));
        
        if (isset($boundsCache[$cacheKey])) {
            return $boundsCache[$cacheKey];
        }

        $minLat = $maxLat = (float)$vertices[0][1];
        $minLng = $maxLng = (float)$vertices[0][0];
        
        foreach ($vertices as $vertex) {
            if (!is_array($vertex) || count($vertex) < 2) {
                continue;
            }
            $lat = (float)$vertex[1];
            $lng = (float)$vertex[0];
            $minLat = min($minLat, $lat);
            $maxLat = max($maxLat, $lat);
            $minLng = min($minLng, $lng);
            $maxLng = max($maxLng, $lng);
        }
        
        $bounds = [
            'minLat' => $minLat,
            'maxLat' => $maxLat,
            'minLng' => $minLng,
            'maxLng' => $maxLng
        ];

        $boundsCache[$cacheKey] = $bounds;
        return $bounds;
    }

    /**
     * Sort array by devices_timestamp in place
     */
    private function sortByDeviceTimestamp(&$data)
    {
        usort($data, function($a, $b) {
            $timeA = strtotime($a['devices_timestamp'] ?? '1970-01-01');
            $timeB = strtotime($b['devices_timestamp'] ?? '1970-01-01');
            return $timeB - $timeA; // Newest first
        });
    }

    /**
     * Optimized point-in-polygon check with bounds optimization
     */
    private function isPointInPolygonOptimized($latitude, $longitude, $polygon)
    {
        if ($polygon['type'] !== 'Polygon' || empty($polygon['coordinates'])) {
            return false;
        }

        $vertices = $polygon['coordinates'][0]; // First ring (exterior)
        
        // Quick bounds check first (much faster)
        $minLat = $maxLat = $vertices[0][1];
        $minLng = $maxLng = $vertices[0][0];
        
        foreach ($vertices as $vertex) {
            $minLat = min($minLat, $vertex[1]);
            $maxLat = max($maxLat, $vertex[1]);
            $minLng = min($minLng, $vertex[0]);
            $maxLng = max($maxLng, $vertex[0]);
        }
        
        // If point is outside bounding box, it's definitely outside polygon
        if ($latitude < $minLat || $latitude > $maxLat || 
            $longitude < $minLng || $longitude > $maxLng) {
            return false;
        }

        // Ray casting algorithm for precise check
        $inside = false;
        $j = count($vertices) - 1;

        for ($i = 0; $i < count($vertices); $i++) {
            $xi = $vertices[$i][0];
            $yi = $vertices[$i][1];
            $xj = $vertices[$j][0];
            $yj = $vertices[$j][1];

            if ((($yi > $latitude) !== ($yj > $latitude)) && 
                ($longitude < ($xj - $xi) * ($latitude - $yi) / ($yj - $yi) + $xi)) {
                $inside = !$inside;
            }
            $j = $i;
        }

        return $inside;
    }

    /**
     * Filter GPS data by warehouse area (optimized version)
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

        $polygon = $warehouseArea->geojson;
        
        return array_filter($gpsData, function($point) use ($polygon) {
            if (!isset($point['latitude']) || !isset($point['longitude'])) {
                return false;
            }

            // Use optimized point-in-polygon check
            return $this->isPointInPolygonOptimized(
                (float)$point['latitude'],
                (float)$point['longitude'],
                $polygon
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
     * Transform GPS tracker data to our format (using devices_timestamp)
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

        // Handle timestamp conversion using devices_timestamp
        $timestamp = $latestPoint['devices_timestamp'] ?? $latestPoint['created_at'] ?? null;
        if ($timestamp) {
            try {
                // Parse the timestamp - API likely provides timestamps in WIB (UTC+7)
                // If it's already in ISO format with timezone, parse it directly
                $carbonTimestamp = \Carbon\Carbon::parse($timestamp);

                // Check if the timestamp already has timezone information
                if ($carbonTimestamp->getTimezone() && $carbonTimestamp->getTimezone()->getName() !== 'UTC') {
                    // If it has a timezone (not UTC), convert to UTC first, then add 7 hours
                    $carbonTimestamp = $carbonTimestamp->utc()->addHours(7);
                    $timestamp = $carbonTimestamp->toISOString();
                } elseif (strpos($timestamp, '+') === false && strpos($timestamp, 'Z') === false) {
                    // If no timezone info in the string, assume it's WIB (UTC+7) and add 7 hours
                    $carbonTimestamp = \Carbon\Carbon::parse($timestamp, 'Asia/Jakarta')->addHours(7);
                    $timestamp = $carbonTimestamp->toISOString();
                } else {
                    // Already has timezone info, add 7 hours
                    $carbonTimestamp = $carbonTimestamp->addHours(7);
                    $timestamp = $carbonTimestamp->toISOString();
                }
            } catch (\Exception $e) {
                Log::warning("Failed to parse GPS devices_timestamp for device {$deviceId}: " . $e->getMessage() . " | Raw timestamp: {$timestamp}");
                $timestamp = now()->addHours(7)->toISOString();
            }
        } else {
            $timestamp = now()->addHours(7)->toISOString();
        }

        // Transform the data structure based on the actual API response format
        return [
            'device_id' => $deviceId,
            'latitude' => (float)($latestPoint['latitude'] ?? 0),
            'longitude' => (float)($latestPoint['longitude'] ?? 0),
            'speed' => (float)($latestPoint['speed'] ?? 0),
            'heading' => $heading,
            'timestamp' => $timestamp, // This will be stored as gps_timestamp
            'raw_data' => $latestPoint
        ];
    }

    /**
     * Optimized GPS track history for a device (using devices_timestamp)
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
                
                if (empty($dataArray)) {
                    return [];
                }
                
                // Determine filtering approach
                $useDateRange = !empty($startDate) && !empty($endDate);
                $startTimestamp = $useDateRange ? strtotime($startDate) : null;
                $endTimestamp = $useDateRange ? strtotime($endDate) : null;
                $cutoffTimestamp = $useDateRange ? null : (time() - ($hours * 3600));
                
                // Single pass filtering and transformation
                $transformedPoints = [];
                foreach ($dataArray as $point) {
                    // Quick validation
                    if (!isset($point['devices_timestamp'])) {
                        continue;
                    }
                    
                    // Optimized time filtering
                    $pointTimestamp = strtotime($point['devices_timestamp']);
                    if ($pointTimestamp === false) {
                        continue;
                    }
                    
                    // Apply appropriate time filter
                    if ($useDateRange) {
                        // Use date range filtering when start/end dates are provided
                        if ($pointTimestamp < $startTimestamp || $pointTimestamp > $endTimestamp) {
                            continue;
                        }
                    } else {
                        // Use hours-based filtering as fallback
                        if ($pointTimestamp < $cutoffTimestamp) {
                            continue;
                        }
                    }
                    
                    // Transform point
                    $transformed = $this->transformSingleGpsPointOptimized($point, $deviceId);
                    if ($transformed) {
                        $transformed['sort_timestamp'] = $pointTimestamp; // Pre-compute for sorting
                        $transformedPoints[] = $transformed;
                    }
                }
                
                // Optimized sorting by pre-computed timestamp (ascending for path tracing)
                if (!empty($transformedPoints)) {
                    usort($transformedPoints, function($a, $b) {
                        return $a['sort_timestamp'] - $b['sort_timestamp'];
                    });
                    
                    // Remove sort helper after sorting
                    foreach ($transformedPoints as &$point) {
                        unset($point['sort_timestamp']);
                    }
                }
                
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
     * Optimized single GPS point transformation
     */
    private function transformSingleGpsPointOptimized($point, $deviceId)
    {
        // Use devices_timestamp as primary timestamp source
        $timestamp = $point['devices_timestamp'] ?? $point['created_at'] ?? null;
        if (!$timestamp) {
            return null;
        }
        
        return [
            'device_id' => $deviceId,
            'latitude' => (float)($point['latitude'] ?? 0),
            'longitude' => (float)($point['longitude'] ?? 0),
            'speed' => (float)($point['speed'] ?? 0),
            'heading' => (int)($point['course'] ?? 0),
            'timestamp' => $timestamp,
            'devices_timestamp' => $point['devices_timestamp'] ?? null,
            'created_at' => date('Y-m-d H:i:s', strtotime($timestamp))
        ];
    }

    /**
     * Transform a single GPS point (public method for continuous sync)
     */
    public function transformSingleGpsRecord($point, $deviceId)
    {
        // Use devices_timestamp as primary timestamp source
        $timestamp = $point['devices_timestamp'] ?? $point['created_at'] ?? null;
        if (!$timestamp) {
            return null;
        }

        try {
            // Parse the timestamp - API likely provides timestamps in WIB (UTC+7)
            // If it's already in ISO format with timezone, parse it directly
            $carbonTimestamp = \Carbon\Carbon::parse($timestamp);

            // Check if the timestamp already has timezone information
            if ($carbonTimestamp->getTimezone() && $carbonTimestamp->getTimezone()->getName() !== 'UTC') {
                // If it has a timezone (not UTC), convert to UTC first, then add 7 hours
                $carbonTimestamp = $carbonTimestamp->utc()->addHours(7);
                $utcTimestamp = $carbonTimestamp->toISOString();
            } elseif (strpos($timestamp, '+') === false && strpos($timestamp, 'Z') === false) {
                // If no timezone info in the string, assume it's WIB (UTC+7) and add 7 hours
                $carbonTimestamp = \Carbon\Carbon::parse($timestamp, 'Asia/Jakarta')->addHours(7);
                $utcTimestamp = $carbonTimestamp->toISOString();
            } else {
                // Already has timezone info, add 7 hours
                $carbonTimestamp = $carbonTimestamp->addHours(7);
                $utcTimestamp = $carbonTimestamp->toISOString();
            }

            return [
                'device_id' => $deviceId,
                'latitude' => (float)($point['latitude'] ?? 0),
                'longitude' => (float)($point['longitude'] ?? 0),
                'speed' => (float)($point['speed'] ?? 0),
                'heading' => (int)($point['course'] ?? 0),
                'timestamp' => $utcTimestamp,
                'devices_timestamp' => $point['devices_timestamp'] ?? null,
                'raw_data' => $point,
                'created_at' => $carbonTimestamp->format('Y-m-d H:i:s')
            ];
        } catch (\Exception $e) {
            Log::warning("Failed to parse GPS timestamp for device {$deviceId}: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Check if GPS data is recent (within specified minutes) - optimized
     */
    public function isDataRecent($gpsData, $maxAgeMinutes = 5)
    {
        if (!$gpsData) {
            return false;
        }

        // Try devices_timestamp first, then timestamp, then fallback
        $timestampField = $gpsData['devices_timestamp'] ?? $gpsData['timestamp'] ?? null;
        
        if (!$timestampField) {
            return false;
        }

        try {
            $timestamp = strtotime($timestampField);
            if ($timestamp === false) {
                return false;
            }
            
            $maxAgeSeconds = $maxAgeMinutes * 60;
            $currentTime = time();
            
            return ($currentTime - $timestamp) <= $maxAgeSeconds;
        } catch (\Exception $e) {
            Log::error("Error parsing GPS timestamp: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Validate and optimize query parameters
     */
    public function validateAndOptimizeQuery($startDate, $endDate, $warehouseId, $deviceId)
    {
        $warnings = [];
        $recommendations = [];
        
        // Validate date range
        if ($startDate && $endDate) {
            $daysDiff = (strtotime($endDate) - strtotime($startDate)) / (24 * 3600);
            
            if ($daysDiff > 30) {
                $warnings[] = "Date range exceeds 30 days, this may result in slow performance";
                $recommendations[] = "Consider using aggregated data or smaller date ranges";
            }
            
            if ($daysDiff < 0) {
                $warnings[] = "End date is before start date";
            }
        }
        
        // Estimate data volume for optimization suggestions
        if ($warehouseId === 'all' || !$warehouseId) {
            $recommendations[] = "Specify a warehouse filter to improve performance";
        }
        
        return [
            'is_valid' => empty($warnings),
            'warnings' => $warnings,
            'recommendations' => $recommendations,
            'suggested_cache_time' => $this->getSuggestedCacheTime($startDate, $endDate)
        ];
    }

    /**
     * Get suggested cache time based on query parameters
     */
    private function getSuggestedCacheTime($startDate, $endDate)
    {
        if (!$startDate || !$endDate) {
            return 1; // 1 minute for live data
        }
        
        $daysDiff = (strtotime($endDate) - strtotime($startDate)) / (24 * 3600);
        
        if ($daysDiff <= 1) {
            return 2; // 2 minutes for recent data
        } elseif ($daysDiff <= 7) {
            return 5; // 5 minutes for weekly data
        } else {
            return 15; // 15 minutes for historical data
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
     * Get optimized filtered GPS data with batch processing
     */
    public function getBatchFilteredData($deviceIds, $startDate = null, $endDate = null, $warehouseId = null, $limit = 1000)
    {
        $allResults = [];
        
        foreach ($deviceIds as $deviceId) {
            try {
                $data = $this->getFilteredDeviceData($deviceId, $startDate, $endDate, $warehouseId);
                
                if (isset($data['data']) && is_array($data['data'])) {
                    // Limit results to prevent memory issues
                    $limitedData = array_slice($data['data'], 0, $limit);
                    $allResults[$deviceId] = $limitedData;
                } else {
                    $allResults[$deviceId] = [];
                }
            } catch (\Exception $e) {
                Log::error("Error fetching batch data for device {$deviceId}: " . $e->getMessage());
                $allResults[$deviceId] = [];
            }
        }
        
        return $allResults;
    }

    /**
     * Get aggregated GPS data for dashboard (optimized for performance)
     */
    public function getAggregatedData($deviceId, $startDate = null, $endDate = null, $intervalMinutes = 5)
    {
        try {
            $data = $this->getFilteredDeviceData($deviceId, $startDate, $endDate);
            
            if (!isset($data['data']) || empty($data['data'])) {
                return [];
            }
            
            // Group data by time intervals to reduce dataset size
            $grouped = [];
            $intervalSeconds = $intervalMinutes * 60;
            
            foreach ($data['data'] as $point) {
                if (!isset($point['devices_timestamp'])) {
                    continue;
                }
                
                $timestamp = strtotime($point['devices_timestamp']);
                $intervalKey = floor($timestamp / $intervalSeconds) * $intervalSeconds;
                $intervalTime = date('Y-m-d H:i:s', $intervalKey);
                
                if (!isset($grouped[$intervalTime])) {
                    $grouped[$intervalTime] = [
                        'timestamp' => $intervalTime,
                        'points' => [],
                        'avg_speed' => 0,
                        'max_speed' => 0,
                        'distance_traveled' => 0
                    ];
                }
                
                $grouped[$intervalTime]['points'][] = $point;
            }
            
            // Calculate aggregated values for each interval
            foreach ($grouped as &$interval) {
                $points = $interval['points'];
                $speedSum = 0;
                $maxSpeed = 0;
                
                foreach ($points as $point) {
                    $speed = (float)($point['speed'] ?? 0);
                    $speedSum += $speed;
                    $maxSpeed = max($maxSpeed, $speed);
                }
                
                $interval['avg_speed'] = count($points) > 0 ? $speedSum / count($points) : 0;
                $interval['max_speed'] = $maxSpeed;
                $interval['point_count'] = count($points);
                
                // Keep only the representative point (latest in interval)
                $interval['representative_point'] = end($points);
                unset($interval['points']); // Remove raw points to save memory
            }
            
            return array_values($grouped);
            
        } catch (\Exception $e) {
            Log::error("Error getting aggregated GPS data for device {$deviceId}: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Debug method to test filtering with sample data
     */
    public function debugFiltering($deviceId, $startDate = null, $endDate = null, $warehouseId = null)
    {
        Log::info("=== DEBUG FILTERING START ===");
        
        // Get raw data first
        $rawData = $this->getDeviceData($deviceId);
        if (!$rawData || !isset($rawData['data'])) {
            Log::error("No raw data available for debugging");
            return ['error' => 'No raw data'];
        }
        
        $originalData = $rawData['data'];
        Log::info("Raw data sample", [
            'total_records' => count($originalData),
            'first_record' => $originalData[0] ?? null,
            'last_record' => end($originalData) ?: null
        ]);
        
        // Test date filtering
        if ($startDate || $endDate) {
            $dateFiltered = $this->applyDateFilter($originalData, $startDate, $endDate);
            Log::info("Date filtering result", [
                'start_date' => $startDate,
                'end_date' => $endDate,
                'before_count' => count($originalData),
                'after_count' => count($dateFiltered)
            ]);
            
            if (!empty($dateFiltered)) {
                Log::info("Date filtered sample", [
                    'first_record_timestamp' => $dateFiltered[0]['devices_timestamp'] ?? 'missing',
                    'last_record_timestamp' => end($dateFiltered)['devices_timestamp'] ?? 'missing'
                ]);
            }
        } else {
            $dateFiltered = $originalData;
        }
        
        // Test warehouse filtering
        if ($warehouseId && $warehouseId !== 'all') {
            $warehouseFiltered = $this->applyWarehouseFilter($dateFiltered, $warehouseId);
            Log::info("Warehouse filtering result", [
                'warehouse_id' => $warehouseId,
                'before_count' => count($dateFiltered),
                'after_count' => count($warehouseFiltered)
            ]);
            
            // Show some coordinates for debugging
            if (!empty($dateFiltered)) {
                $sampleCoords = array_slice($dateFiltered, 0, 5);
                foreach ($sampleCoords as $i => $coord) {
                    Log::info("Sample coordinate {$i}", [
                        'lat' => $coord['latitude'] ?? 'missing',
                        'lng' => $coord['longitude'] ?? 'missing',
                        'timestamp' => $coord['devices_timestamp'] ?? 'missing'
                    ]);
                }
            }
        } else {
            $warehouseFiltered = $dateFiltered;
        }
        
        Log::info("=== DEBUG FILTERING END ===");
        
        return [
            'original_count' => count($originalData),
            'date_filtered_count' => count($dateFiltered),
            'warehouse_filtered_count' => count($warehouseFiltered),
            'sample_data' => array_slice($warehouseFiltered, 0, 3)
        ];
    }

    /**
     * Quick method to test if warehouse area is valid
     */
    public function testWarehouseArea($warehouseId)
    {
        try {
            $warehouseArea = \App\Models\WarehouseArea::find($warehouseId);
            if (!$warehouseArea) {
                return ['error' => 'Warehouse not found'];
            }
            
            $result = [
                'id' => $warehouseArea->id,
                'name' => $warehouseArea->name,
                'has_geojson' => !empty($warehouseArea->geojson),
                'geojson_type' => $warehouseArea->geojson['type'] ?? 'unknown'
            ];
            
            if (!empty($warehouseArea->geojson)) {
                $bounds = $this->calculatePolygonBounds($warehouseArea->geojson['coordinates'][0] ?? []);
                $result['bounds'] = $bounds;
            }
            
            return $result;
        } catch (\Exception $e) {
            return ['error' => $e->getMessage()];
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

        // Check if data is recent (within 10 minutes for consistency with dashboard)
        if (!$this->isDataRecent($gpsData, 10)) {
            return 'offline';
        }

        // Determine status based on speed
        $speed = (float) ($gpsData['speed'] ?? 0);

        // Idle if speed is below 0.5 km/h and data is still being sent
        if ($speed < 0.5) {
            return 'idle';
        }

        // Active if speed is 0.5 km/h or above
        return 'active';
    }
}