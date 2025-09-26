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