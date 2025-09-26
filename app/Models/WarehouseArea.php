<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WarehouseArea extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'type',
        'geojson',
        'color',
    ];

    protected $casts = [
        'geojson' => 'array',
    ];

    public function forklifts(): HasMany
    {
        return $this->hasMany(Forklift::class, 'current_area_id');
    }

    public function locations(): HasMany
    {
        return $this->hasMany(ForkliftLocation::class, 'area_id');
    }
}