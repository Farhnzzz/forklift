<?php

namespace App\Observers;

use App\Models\WarehouseArea;
use App\Http\Controllers\ForkliftController;
use App\Models\Forklift;

class WarehouseAreaObserver
{
    public function created(WarehouseArea $warehouseArea): void
    {
        \Log::info("New warehouse area '{$warehouseArea->name}' created");
    }

    public function updated(WarehouseArea $warehouseArea): void
    {
        if ($warehouseArea->isDirty('geojson')) {
            \Log::info("Warehouse area '{$warehouseArea->name}' geometry updated - rechecking forklift positions");
            $this->updateForkliftAreas($warehouseArea);
        }
    }

    public function saving(WarehouseArea $warehouseArea): void
    {
        // Validation happens in controller, but we can log here
        if ($warehouseArea->isDirty('geojson')) {
            \Log::info("Validating geometry for warehouse area: {$warehouseArea->name}");
        }
    }

    private function updateForkliftAreas(WarehouseArea $warehouseArea)
    {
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
                    \Log::info("Updated forklift {$forklift->unit_id} area due to warehouse geometry change");
                }
            }
        }
        
        \Log::info("Completed recalculating forklift areas. {$updated} forklifts changed areas.");
    }

    public function deleted(WarehouseArea $warehouseArea): void
    {
        \Log::info("Warehouse area '{$warehouseArea->name}' deleted");
    }
}