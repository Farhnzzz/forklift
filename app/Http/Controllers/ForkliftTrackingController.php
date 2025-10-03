<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Forklift;
use App\Models\WarehouseArea;
use Carbon\Carbon;

class ForkliftTrackingController extends Controller
{
    public function index()
    {
        // Load forklifts with today's latest location instead of all-time latest
        $forklifts = Forklift::with(['currentArea', 'todayLatestLocation'])->get();
        $warehouseAreas = WarehouseArea::select('id', 'name', 'type', 'color')->orderBy('name')->get();
        
        // Add current date for display
        $currentDate = today()->format('Y-m-d');
        
        return view('forklift.tracking', compact('forklifts', 'warehouseAreas', 'currentDate'));
    }
}