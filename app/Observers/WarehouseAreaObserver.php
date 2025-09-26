<?php

namespace App\Observers;

use App\Models\WarehouseArea;
use App\Http\Controllers\ForkliftController;
use App\Models\Forklift;

class WarehouseAreaObserver
{
    /**
     * Handle the WarehouseArea "created" event.
     */
    public function created(WarehouseArea $warehouseArea): void
    {
        //
    }

    /**
     * Handle the WarehouseArea "updated" event.
     */
    public function updated(WarehouseArea $warehouseArea): void
    {
        if ($warehouseArea->isDirty('geojson')) {
            \Log::info("Warehouse area '{$warehouseArea->name}' updated - rechecking forklift positions");
            $this->updateForkliftAreas($warehouseArea);
        }
    }

    private function updateForkliftAreas(WarehouseArea $warehouseArea)
    {
        // Get all forklifts
        $forklifts = Forklift::with('latestLocation')->get();
        $controller = app()->make(ForkliftController::class);
        $updated = 0;
        
        foreach ($forklifts as $forklift) {
            if ($forklift->latestLocation) {
                $oldAreaId = $forklift->current_area_id;
                
                $controller->updateForkliftArea(
                    $forklift, 
                    $forklift->latestLocation->latitude, 
                    $forklift->latestLocation->longitude
                );
                
                $forklift->refresh();
                
                if ($oldAreaId !== $forklift->current_area_id) {
                    $updated++;
                    \Log::info("Updated forklift {$forklift->unit_id} area due to warehouse change");
                }
            }
        }
        
        \Log::info("Completed recalculating forklift areas. {$updated} forklifts changed areas.");
    }

    /**
     * Handle the WarehouseArea "deleted" event.
     */
    public function deleted(WarehouseArea $warehouseArea): void
    {
        //
    }

    /**
     * Handle the WarehouseArea "restored" event.
     */
    public function restored(WarehouseArea $warehouseArea): void
    {
        //
    }

    /**
     * Handle the WarehouseArea "force deleted" event.
     */
    public function forceDeleted(WarehouseArea $warehouseArea): void
    {
        //
    }
}
