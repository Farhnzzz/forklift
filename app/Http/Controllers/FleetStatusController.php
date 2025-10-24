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
        // Get all forklifts with their relationships
        $forklifts = Forklift::with(['currentArea', 'latestLocation'])->get();
        
        // Calculate statistics
        $stats = [
            'total' => $forklifts->count(),
            'active' => $forklifts->where('status', 'active')->count(),
            'idle' => $forklifts->where('status', 'idle')->count(),
            'offline' => $forklifts->where('status', 'offline')->count(),
        ];
        
        // Calculate today's operational hours based on real GPS data
        $activeForklifts = $forklifts->where('status', 'active');
        $totalActiveTime = 0;
        $activeUnitsCount = 0;

        foreach ($activeForklifts as $forklift) {
            // Calculate actual active time from GPS data
            $todayLocations = $forklift->locations()
                ->whereDate('gps_timestamp', today())
                ->orderBy('gps_timestamp')
                ->get();

            if ($todayLocations->count() > 1) {
                // Calculate time span from first to last GPS reading
                $firstLocation = $todayLocations->first();
                $lastLocation = $todayLocations->last();
                $activeSeconds = $lastLocation->gps_timestamp->diffInSeconds($firstLocation->gps_timestamp);

                // Only count as active time if there's been movement (more than just GPS readings)
                if ($activeSeconds > 0) {
                    $activeHours = $activeSeconds / 3600;
                    $totalActiveTime += $activeHours;
                    $activeUnitsCount++;
                }
            } elseif ($todayLocations->count() == 1) {
                // If only one reading today, use journey_time as fallback
                $journeyTime = $forklift->journey_time;
                if ($journeyTime && $journeyTime !== '00:00:00') {
                    $timeParts = explode(':', $journeyTime);
                    $hours = (int)$timeParts[0] + ((int)$timeParts[1] / 60) + ((int)$timeParts[2] / 3600);
                    $totalActiveTime += $hours;
                    $activeUnitsCount++;
                }
            }
        }

        // Calculate real idle time from GPS stop sequences for idle forklifts only
        $totalIdleTime = 0;

        // Get idle forklifts that have GPS data today
        $idleForkliftsWithData = Forklift::where('status', 'idle')
            ->whereHas('locations', function($query) {
                $query->whereDate('gps_timestamp', today());
            })->get();

        foreach ($idleForkliftsWithData as $forklift) {
            $todayLocations = $forklift->locations()
                ->whereDate('gps_timestamp', today())
                ->orderBy('gps_timestamp')
                ->get();

            // Only calculate idle time if we have enough data points to analyze patterns
            if ($todayLocations->count() < 2) {
                // If only one data point, assume 8 hours idle time
                $totalIdleTime += 8;
                continue;
            }

            $idleSeconds = 0;

            // Calculate idle time from consecutive stopped locations
            $stoppedSequences = [];
            $currentSequence = [];

            foreach ($todayLocations as $location) {
                // Debug: log location data
                // \Log::info("Location: {$location->id}, timestamp: {$location->gps_timestamp}, is_stopped: {$location->is_stopped}");

                if ($location->is_stopped) {
                    $currentSequence[] = $location;
                } else {
                    if (!empty($currentSequence)) {
                        $stoppedSequences[] = $currentSequence;
                        $currentSequence = [];
                    }
                }
            }

            // Don't forget the last sequence
            if (!empty($currentSequence)) {
                $stoppedSequences[] = $currentSequence;
            }

            // Calculate duration for each stop sequence
            foreach ($stoppedSequences as $sequence) {
                if (count($sequence) > 1) {
                    // Multiple consecutive stops - use time between first and last
                    $firstStop = $sequence[0];
                    $lastStop = end($sequence);

                    // Ensure timestamps are in correct order (first should be before last)
                    if ($firstStop->gps_timestamp->lte($lastStop->gps_timestamp)) {
                        $sequenceDuration = $lastStop->gps_timestamp->diffInSeconds($firstStop->gps_timestamp);
                        $idleSeconds += $sequenceDuration;
                    } else {
                        // If timestamps are out of order, skip this sequence
                        continue;
                    }
                } elseif (count($sequence) == 1) {
                    // Single stop - estimate 15 minutes (current logic)
                    $idleSeconds += 900; // 15 minutes
                }
            }

            // If no stopped sequences found, assume full day idle (8 hours)
            if (empty($stoppedSequences)) {
                $idleSeconds = 8 * 3600; // 8 hours
            }

            $totalIdleTime += ($idleSeconds / 3600); // Convert to hours
        }

        // Ensure idle time is not negative
        $totalIdleTime = max(0, $totalIdleTime);

        // For forklifts with no GPS data today but marked as idle, estimate 8 hours
        $idleForkliftsWithoutData = Forklift::where('status', 'idle')
            ->whereDoesntHave('locations', function($query) {
                $query->whereDate('gps_timestamp', today());
            })
            ->get();

        $totalIdleTime += $idleForkliftsWithoutData->count() * 8;

        // Calculate average operational time per active unit
        $avgTimePerUnit = $activeUnitsCount > 0 ? $totalActiveTime / $activeUnitsCount : 0;
        
        // Add operational stats to the stats array
        $stats['today_operations'] = [
            'active_time' => round($totalActiveTime, 1),
            'idle_time' => round($totalIdleTime, 1),
            'avg_per_unit' => round($avgTimePerUnit, 1),
        ];
        
        // Calculate area distribution
        $areaDistribution = [];
        $areas = WarehouseArea::withCount('forklifts')->get();
        
        foreach ($areas as $area) {
            if ($area->forklifts_count > 0) {
                $areaDistribution[] = [
                    'name' => $area->name,
                    'count' => $area->forklifts_count,
                    'color' => $area->color ?? '#9C27B0',
                ];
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