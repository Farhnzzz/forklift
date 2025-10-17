<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ForkliftTrackingController;
use App\Http\Controllers\ForkliftController;
use App\Http\Controllers\WarehouseAreaController;
use App\Http\Controllers\FleetStatusController;
use Illuminate\Http\Request;

Route::get('/forklift', [ForkliftTrackingController::class, 'index'])->name('forklift.tracking');

Route::get('/gps-dashboard', function () {
    return response()->file(resource_path('views/gps-dashboard.html'));
})->name('gps.dashboard');

Route::get('/', function () {
    return redirect('/forklift');
});

Route::prefix('forklift')->group(function () {
    Route::get('/positions', [ForkliftController::class, 'getPositions']);
    Route::get('/stats/{unitId}', [ForkliftController::class, 'getStats']);
    Route::get('/overview', [ForkliftController::class, 'getOverview']);
    Route::get('/{unitId}/path', [ForkliftController::class, 'getPath']);
    Route::post('/{unitId}/position', [ForkliftController::class, 'updatePosition']);
    Route::get('/warehouses', [ForkliftController::class, 'getWarehouses']);
    
    // New GPS-related endpoints
    Route::post('/sync', [ForkliftController::class, 'forceSync']);
    Route::get('/gps-status', [ForkliftController::class, 'getGpsStatus']);
    Route::get('/test-gps/{deviceId}', [ForkliftController::class, 'testGpsConnection']);
    
    // New filtered tracking endpoint
    Route::get('/tracking/filtered', [ForkliftController::class, 'getFilteredTrackingData']);
    Route::get('/tracking/clear-cache', [ForkliftController::class, 'clearTrackingCache']);
    Route::get('/current-speed/{unitId}', [ForkliftController::class, 'getCurrentSpeed']);
});


Route::prefix('warehouse')->name('warehouse.')->group(function () {
    Route::get('/areas', [WarehouseAreaController::class, 'index'])->name('areas');
    Route::get('/areas/create', [WarehouseAreaController::class, 'create'])->name('areas.create');
    Route::post('/areas', [WarehouseAreaController::class, 'store'])->name('areas.store');
    Route::get('/areas/{area}/edit', [WarehouseAreaController::class, 'edit'])->name('areas.edit');
    Route::put('/areas/{area}', [WarehouseAreaController::class, 'update'])->name('areas.update');
    Route::delete('/areas/{area}', [WarehouseAreaController::class, 'destroy'])->name('areas.destroy');
    
    // GeoJSON and intersection routes
    Route::get('/areas/geojson', [WarehouseAreaController::class, 'getAreasGeoJson'])->name('areas.geojson');
    Route::post('/areas/check-intersection', [WarehouseAreaController::class, 'checkIntersection'])->name('areas.check-intersection');
});

// Alternative routes for direct access (compatibility)
Route::get('/warehouse-areas', [WarehouseAreaController::class, 'getAreasGeoJson']);
Route::post('/warehouse-areas/check-intersection', [WarehouseAreaController::class, 'checkIntersection']);


Route::get('/fleet-status', [FleetStatusController::class, 'index'])->name('fleet.status');

Route::get('/test-area-detection', function() {
    $controller = app()->make(ForkliftController::class);
    $forklift = \App\Models\Forklift::find(1); // Use your actual forklift ID
    
    if (!$forklift) {
        return response()->json(['error' => 'Forklift not found']);
    }
    
    $lat = -7.6271899545691;
    $lng = 112.81674775838;
    
    $result = $controller->testAreaDetection($forklift, $lat, $lng);
    return response()->json($result);
});

