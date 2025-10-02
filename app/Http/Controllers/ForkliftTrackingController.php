<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Forklift;
use App\Models\WarehouseArea;

class ForkliftTrackingController extends Controller
{
    public function index()
    {
        $forklifts = Forklift::with(['currentArea', 'latestLocation'])->get();
        $warehouseAreas = WarehouseArea::select('id', 'name', 'type', 'color')->orderBy('name')->get();
        
        return view('forklift.tracking', compact('forklifts', 'warehouseAreas'));
    }
}