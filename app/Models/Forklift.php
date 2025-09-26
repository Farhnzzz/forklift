<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Forklift extends Model
{
    use HasFactory;

    protected $fillable = [
        'unit_id',
        'operator',
        'status',
        'current_speed',
        'avg_speed',
        'current_area_id',
        'last_active_at',
    ];

    protected $casts = [
        'last_active_at' => 'datetime',
    ];

    public function currentArea(): BelongsTo
    {
        return $this->belongsTo(WarehouseArea::class, 'current_area_id');
    }

    public function locations(): HasMany
    {
        return $this->hasMany(ForkliftLocation::class);
    }

    public function latestLocation()
    {
        return $this->hasOne(ForkliftLocation::class)->latest();
    }

    public function todayStops()
    {
        return $this->hasMany(ForkliftLocation::class)
            ->where('is_stopped', true)
            ->whereDate('created_at', today());
    }

    public function getJourneyTimeAttribute()
    {
        $firstLocation = $this->locations()
            ->whereDate('created_at', today())
            ->orderBy('created_at')
            ->first();

        if (!$firstLocation) {
            return '00:00:00';
        }

        $totalSeconds = now()->diffInSeconds($firstLocation->created_at);
        $hours = floor($totalSeconds / 3600);
        $minutes = floor(($totalSeconds - ($hours * 3600)) / 60);
        $seconds = $totalSeconds - ($hours * 3600) - ($minutes * 60);

        return sprintf('%02d:%02d:%02d', $hours, $minutes, $seconds);
    }
}