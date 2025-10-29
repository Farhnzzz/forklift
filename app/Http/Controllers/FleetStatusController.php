<?php

namespace App\Http\Controllers;

use App\Models\Forklift;
use App\Models\ForkliftLocation;
use App\Models\WarehouseArea;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FleetStatusController extends Controller
{
    public function index()
    {
        /**
         * Fleet Status Dashboard Logic
         * 
         * Status Determination:
         * - ACTIVE: Has GPS data within last 10 minutes AND speed >= 5 km/h
         * - IDLE: Has GPS data within last 10 minutes AND speed < 5 km/h
         * - OFFLINE: No GPS data received in the last 10 minutes
         */
        
        // Get all forklifts with their relationships
        $forklifts = Forklift::with(['currentArea', 'latestLocation'])->get();
        
        // Calculate statistics based on latest GPS data
        $stats = [
            'total' => $forklifts->count(),
            'active' => 0,
            'idle' => 0,
            'offline' => 0,
        ];
        
        // Calculate today's operational hours based on real GPS speed data
        $totalActiveTime = 0;
        $totalIdleTime = 0;
        $activeUnitsCount = 0;
        $idleUnitsCount = 0;
        
        // Define offline threshold: 10 minutes
        $offlineThreshold = now()->subMinutes(10);

        foreach ($forklifts as $forklift) {
            // Get the absolute latest location (not just today's)
            $latestLocation = ForkliftLocation::where('forklift_id', $forklift->id)
                ->orderBy('gps_timestamp', 'desc')
                ->first();
            
            if ($latestLocation && $latestLocation->gps_timestamp >= $offlineThreshold) {
                // Forklift is online (has data within last 10 minutes)
                $currentSpeed = $latestLocation->speed ?? 0;
                
                // Determine status based on speed: active if >= 5 km/h, idle if < 5 km/h
                if ($currentSpeed >= 5) {
                    $forklift->status = 'active';
                    $stats['active']++;
                    $activeUnitsCount++;
                } else {
                    $forklift->status = 'idle';
                    $stats['idle']++;
                    $idleUnitsCount++;
                }
                
                // Calculate operational time based on speed thresholds throughout the day
                $todayLocations = ForkliftLocation::where('forklift_id', $forklift->id)
                    ->whereDate('gps_timestamp', today())
                    ->orderBy('gps_timestamp')
                    ->get();
                
                if ($todayLocations->count() > 1) {
                    $previousLocation = null;
                    $activeSeconds = 0;
                    $idleSeconds = 0;
                    
                    foreach ($todayLocations as $location) {
                        if ($previousLocation) {
                            $timeDiff = $previousLocation->gps_timestamp->diffInSeconds($location->gps_timestamp);
                            
                            // Determine status based on speed of current location (>= 5 km/h = active)
                            $speed = $location->speed ?? 0;
                            if ($speed >= 5) {
                                $activeSeconds += $timeDiff;
                            } else {
                                $idleSeconds += $timeDiff;
                            }
                        }
                        $previousLocation = $location;
                    }
                    
                    $totalActiveTime += ($activeSeconds / 3600); // Convert to hours
                    $totalIdleTime += ($idleSeconds / 3600); // Convert to hours
                } elseif ($todayLocations->count() == 1) {
                    // Single data point - determine status based on its speed
                    $speed = $todayLocations->first()->speed ?? 0;
                    if ($speed >= 5) {
                        // Assume 8 hours active if single active reading
                        $totalActiveTime += 8;
                    } else {
                        // Assume 8 hours idle if single idle reading
                        $totalIdleTime += 8;
                    }
                }
            } else {
                // No GPS data in last 10 minutes - consider offline
                $forklift->status = 'offline';
                $stats['offline']++;
            }
        }

        // Ensure times are not negative
        $totalActiveTime = max(0, $totalActiveTime);
        $totalIdleTime = max(0, $totalIdleTime);

        // Calculate average operational time per unit (forklifts with GPS data today)
        $unitsWithDataToday = $forklifts->filter(function($forklift) {
            return ForkliftLocation::where('forklift_id', $forklift->id)
                ->whereDate('gps_timestamp', today())
                ->exists();
        })->count();
        
        $avgTimePerUnit = $unitsWithDataToday > 0 ? ($totalActiveTime + $totalIdleTime) / $unitsWithDataToday : 0;
        
        // Add operational stats to the stats array
        $stats['today_operations'] = [
            'active_time' => round($totalActiveTime, 1),
            'idle_time' => round($totalIdleTime, 1),
            'avg_per_unit' => round($avgTimePerUnit, 1),
        ];
        
        // Calculate area distribution based on latest GPS location of each forklift
        $areaDistribution = [];
        
        // Get the latest location for each forklift with area information
        $latestLocations = ForkliftLocation::select('forklift_id', 'area_id', 'gps_timestamp')
            ->whereIn('id', function($query) {
                $query->select(DB::raw('MAX(id)'))
                    ->from('forklift_locations')
                    ->whereNotNull('area_id')
                    ->groupBy('forklift_id');
            })
            ->with('area')
            ->get();
        
        // Count forklifts per area
        $areaCounts = [];
        foreach ($latestLocations as $location) {
            if ($location->area) {
                $areaId = $location->area->id;
                if (!isset($areaCounts[$areaId])) {
                    $areaCounts[$areaId] = [
                        'name' => $location->area->name,
                        'color' => $location->area->color ?? '#9C27B0',
                        'count' => 0
                    ];
                }
                $areaCounts[$areaId]['count']++;
            }
        }
        
        // Convert to array format for chart
        foreach ($areaCounts as $areaData) {
            if ($areaData['count'] > 0) {
                $areaDistribution[] = $areaData;
            }
        }
        
        // Get recent activities (most recent activity per forklift)
        $recentActivities = ForkliftLocation::with(['forklift', 'area'])
            ->select('forklift_locations.*')
            ->from(function ($query) {
                $query->select('forklift_id', DB::raw('MAX(gps_timestamp) as latest_gps_timestamp'))
                    ->from('forklift_locations')
                    ->groupBy('forklift_id');
            }, 'latest_activities')
            ->join('forklift_locations', function ($join) {
                $join->on('forklift_locations.forklift_id', '=', 'latest_activities.forklift_id')
                     ->on('forklift_locations.gps_timestamp', '=', 'latest_activities.latest_gps_timestamp');
            })
            ->orderBy('forklift_locations.gps_timestamp', 'desc')
            ->get();
            
        return view('fleet.status', compact('forklifts', 'stats', 'areaDistribution', 'recentActivities'));
    }
}