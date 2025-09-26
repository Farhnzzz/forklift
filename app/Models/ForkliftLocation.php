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
    ];

    protected $casts = [
        'is_stopped' => 'boolean',
    ];

    public function forklift(): BelongsTo
    {
        return $this->belongsTo(Forklift::class);
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(WarehouseArea::class, 'area_id');
    }
}