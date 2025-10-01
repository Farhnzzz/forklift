<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ForkliftLocation extends Model
{
    use HasFactory;

    protected $fillable = [
        'forklift_id',
        'latitude',
        'longitude',
        'speed',
        'heading',
        'is_stopped',
        'area_id',
        'gps_timestamp',
        'raw_gps_data',
    ];

    protected $casts = [
        'is_stopped' => 'boolean',
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
        'speed' => 'decimal:3',
        'heading' => 'integer',
        'gps_timestamp' => 'datetime',
        'raw_gps_data' => 'array',
    ];

    public function forklift(): BelongsTo
    {
        return $this->belongsTo(Forklift::class);
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(WarehouseArea::class, 'area_id');
    }

    /**
     * Scope for getting locations within a specific area
     */
    public function scopeInArea($query, $areaId)
    {
        return $query->where('area_id', $areaId);
    }

    /**
     * Scope for getting stopped locations
     */
    public function scopeStopped($query)
    {
        return $query->where('is_stopped', true);
    }

    /**
     * Scope for getting moving locations
     */
    public function scopeMoving($query)
    {
        return $query->where('is_stopped', false);
    }
}