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
        
        // Calculate today's operational hours
        $activeForklifts = $forklifts->where('status', 'active');
        $totalActiveTime = 0;
        $activeUnitsCount = 0;
        
        foreach ($activeForklifts as $forklift) {
            $journeyTime = $forklift->journey_time;
            if ($journeyTime && $journeyTime !== '00:00:00') {
                // Convert HH:MM:SS to hours
                $timeParts = explode(':', $journeyTime);
                $hours = (int)$timeParts[0] + ((int)$timeParts[1] / 60) + ((int)$timeParts[2] / 3600);
                $totalActiveTime += $hours;
                $activeUnitsCount++;
            }
        }
        
        // Calculate idle time based on current idle forklifts and estimated daily operation
        $idleForklifts = $forklifts->where('status', 'idle');
        $idleUnitsCount = $idleForklifts->count();
        
        // Estimate idle time: assume forklifts operate 8 hours per day on average
        // Idle time = (idle units * 8 hours) + any additional idle time from stops
        $estimatedIdleTime = $idleUnitsCount * 8; // 8 hours per idle unit
        
        // Add idle time from today's stops (existing logic)
        $todayStops = ForkliftLocation::where('is_stopped', true)
            ->whereDate('created_at', today())
            ->get();
            
        foreach ($todayStops as $stop) {
            // Assume average stop duration of 15 minutes if we don't have end time
            $estimatedIdleTime += 0.25; // 15 minutes = 0.25 hours
        }
        
        // Ensure idle time doesn't exceed reasonable daily limits
        $totalIdleTime = min($estimatedIdleTime, 24 * $idleUnitsCount);
        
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
        
        // Get recent activities (last 10 location changes)
        $recentActivities = ForkliftLocation::with(['forklift', 'area'])
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();
            
        // Get maintenance information
        $maintenanceNeeded = Forklift::where('status', '!=', 'offline')
            ->inRandomOrder()
            ->get();
        
        return view('fleet.status', compact('forklifts', 'stats', 'areaDistribution', 'recentActivities', 'maintenanceNeeded'));
    }
}