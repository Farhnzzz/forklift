<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Carbon\Carbon;

class Forklift extends Model
{
    use HasFactory;

    protected $fillable = [
        'unit_id',
        'gps_device_id',
        'operator',
        'status',
        'current_latitude',
        'current_longitude',
        'current_speed',
        'avg_speed',
        'current_area_id',
        'last_active_at',
    ];

    protected $casts = [
        'last_active_at' => 'datetime',
        'current_latitude' => 'decimal:8',
        'current_longitude' => 'decimal:8',
        'current_speed' => 'decimal:3',
        'avg_speed' => 'decimal:3',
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

    public function todayLatestLocation()
    {
        return $this->hasOne(ForkliftLocation::class)
            ->whereDate('gps_timestamp', today())
            ->latest('gps_timestamp');
    }

    public function todayStops()
    {
        return $this->hasMany(ForkliftLocation::class)
            ->where('is_stopped', true)
            ->whereDate('created_at', today());
    }

    /**
     * Get recent locations for this forklift
     */
    public function recentLocations($limit = 50)
    {
        return $this->locations()
                    ->orderBy('created_at', 'desc')
                    ->limit($limit)
                    ->get();
    }

    /**
     * Get today's journey time
     */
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

    /**
     * Check if forklift needs maintenance
     */
    public function needsMaintenance()
    {
        return $this->last_active_at && 
               $this->last_active_at->lt(Carbon::now()->subDays(7));
    }

    /**
     * Get current position as array
     */
    public function getCurrentPosition()
    {
        return [
            'latitude' => $this->current_latitude,
            'longitude' => $this->current_longitude,
            'speed' => $this->current_speed,
            'area_id' => $this->current_area_id
        ];
    }
}