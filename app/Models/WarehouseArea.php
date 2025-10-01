<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class WarehouseArea extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'type', 
        'color',
        'geojson'
    ];

    protected $casts = [
        'geojson' => 'array'
    ];

    public function forklifts(): HasMany
    {
        return $this->hasMany(Forklift::class, 'current_area_id');
    }

    public function locations(): HasMany
    {
        return $this->hasMany(ForkliftLocation::class, 'area_id');
    }

    /**
     * Check if this area intersects with existing areas
     */
    public function intersectsWithExisting($excludeId = null)
    {
        $query = self::select('id', 'name', 'type', 'geojson');
        
        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }
        
        $existingAreas = $query->get();
        $intersecting = collect();
        
        foreach ($existingAreas as $area) {
            if ($this->intersectsWith($area)) {
                $intersecting->push($area);
            }
        }
        
        return $intersecting;
    }

    /**
     * Check if this area intersects with another area
     */
    public function intersectsWith(WarehouseArea $otherArea)
    {
        $thisPolygon = $this->getPolygonCoordinates();
        $otherPolygon = $otherArea->getPolygonCoordinates();
        
        if (!$thisPolygon || !$otherPolygon) {
            return false;
        }
        
        return $this->polygonsIntersect($thisPolygon, $otherPolygon);
    }

    /**
     * Get overlap details with existing areas
     */
    public function getOverlapDetails($excludeId = null)
    {
        $intersecting = $this->intersectsWithExisting($excludeId);
        $details = collect();
        
        foreach ($intersecting as $area) {
            $overlapPercentage = $this->calculateOverlapPercentage($area);
            
            $areaValue = $this->calculatePolygonArea($area->getPolygonCoordinates());
            
            $details->push((object)[
                'id' => $area->id,
                'name' => $area->name,
                'type' => $area->type,
                'existing_area' => $this->formatAreaValue($areaValue),
                'overlap_percentage' => round($overlapPercentage, 2)
            ]);
        }
        
        return $details;
    }

    /**
     * Get polygon coordinates from geojson
     */
    public function getPolygonCoordinates()
    {
        if (!$this->geojson || !isset($this->geojson['coordinates'])) {
            return null;
        }

        $coordinates = $this->geojson['coordinates'];
        
        // Handle both Polygon and MultiPolygon
        if ($this->geojson['type'] === 'Polygon') {
            return $coordinates[0]; // First ring (exterior)
        } elseif ($this->geojson['type'] === 'MultiPolygon') {
            return $coordinates[0][0]; // First polygon, first ring
        }
        
        return null;
    }

    /**
     * Check if two polygons intersect using ray casting algorithm
     */
    private function polygonsIntersect($polygon1, $polygon2)
    {
        // Check if any vertex of polygon1 is inside polygon2
        foreach ($polygon1 as $point) {
            if ($this->pointInPolygon($point, $polygon2)) {
                return true;
            }
        }
        
        // Check if any vertex of polygon2 is inside polygon1
        foreach ($polygon2 as $point) {
            if ($this->pointInPolygon($point, $polygon1)) {
                return true;
            }
        }
        
        // Check if any edges intersect
        for ($i = 0; $i < count($polygon1); $i++) {
            $edge1Start = $polygon1[$i];
            $edge1End = $polygon1[($i + 1) % count($polygon1)];
            
            for ($j = 0; $j < count($polygon2); $j++) {
                $edge2Start = $polygon2[$j];
                $edge2End = $polygon2[($j + 1) % count($polygon2)];
                
                if ($this->linesIntersect($edge1Start, $edge1End, $edge2Start, $edge2End)) {
                    return true;
                }
            }
        }
        
        return false;
    }

    /**
     * Check if a point is inside a polygon using ray casting algorithm
     */
    private function pointInPolygon($point, $polygon)
    {
        $x = $point[0]; // longitude
        $y = $point[1]; // latitude
        
        $inside = false;
        $j = count($polygon) - 1;
        
        for ($i = 0; $i < count($polygon); $i++) {
            $xi = $polygon[$i][0];
            $yi = $polygon[$i][1];
            $xj = $polygon[$j][0];
            $yj = $polygon[$j][1];
            
            if ((($yi > $y) !== ($yj > $y)) && 
                ($x < ($xj - $xi) * ($y - $yi) / ($yj - $yi) + $xi)) {
                $inside = !$inside;
            }
            $j = $i;
        }
        
        return $inside;
    }

    /**
     * Check if two line segments intersect
     */
    private function linesIntersect($p1, $q1, $p2, $q2)
    {
        $o1 = $this->orientation($p1, $q1, $p2);
        $o2 = $this->orientation($p1, $q1, $q2);
        $o3 = $this->orientation($p2, $q2, $p1);
        $o4 = $this->orientation($p2, $q2, $q1);
        
        // General case
        if ($o1 !== $o2 && $o3 !== $o4) {
            return true;
        }
        
        // Special cases
        // p1, q1 and p2 are colinear and p2 lies on segment p1q1
        if ($o1 === 0 && $this->onSegment($p1, $p2, $q1)) return true;
        
        // p1, q1 and q2 are colinear and q2 lies on segment p1q1
        if ($o2 === 0 && $this->onSegment($p1, $q2, $q1)) return true;
        
        // p2, q2 and p1 are colinear and p1 lies on segment p2q2
        if ($o3 === 0 && $this->onSegment($p2, $p1, $q2)) return true;
        
        // p2, q2 and q1 are colinear and q1 lies on segment p2q2
        if ($o4 === 0 && $this->onSegment($p2, $q1, $q2)) return true;
        
        return false;
    }

    /**
     * Find orientation of ordered triplet (p, q, r)
     */
    private function orientation($p, $q, $r)
    {
        $val = ($q[1] - $p[1]) * ($r[0] - $q[0]) - ($q[0] - $p[0]) * ($r[1] - $q[1]);
        
        if ($val === 0) return 0; // colinear
        return ($val > 0) ? 1 : 2; // clock or counterclock wise
    }

    /**
     * Check if point q lies on line segment pr
     */
    private function onSegment($p, $q, $r)
    {
        return ($q[0] <= max($p[0], $r[0]) && $q[0] >= min($p[0], $r[0]) &&
                $q[1] <= max($p[1], $r[1]) && $q[1] >= min($p[1], $r[1]));
    }

    /**
     * Calculate overlap percentage between two areas
     */
    private function calculateOverlapPercentage(WarehouseArea $otherArea)
    {
        // This is a simplified calculation
        // For accurate calculation, you would need a proper geometry library
        $thisArea = $this->calculatePolygonArea($this->getPolygonCoordinates());
        $otherArea = $this->calculatePolygonArea($otherArea->getPolygonCoordinates());
        
        if ($thisArea === 0 || $otherArea === 0) {
            return 0;
        }
        
        // Simplified overlap calculation (this is approximate)
        $smallerArea = min($thisArea, $otherArea);
        return ($smallerArea / max($thisArea, $otherArea)) * 100;
    }

    /**
     * Calculate polygon area using shoelace formula
     */
    private function calculatePolygonArea($coordinates)
    {
        if (!$coordinates || count($coordinates) < 3) {
            return 0;
        }
        
        // Convert coordinates from degrees to approximate meters using UTM projection
        $areaInSquareDegrees = 0;
        $n = count($coordinates);
        
        for ($i = 0; $i < $n; $i++) {
            $j = ($i + 1) % $n;
            $areaInSquareDegrees += $coordinates[$i][0] * $coordinates[$j][1];
            $areaInSquareDegrees -= $coordinates[$j][0] * $coordinates[$i][1];
        }
        
        $areaInSquareDegrees = abs($areaInSquareDegrees) / 2;
        
        // Convert from square degrees to square meters
        // Approximation: 1 degree ≈ 111,320 meters at equator
        // For latitude around -7° (Central Java), the conversion factor is roughly:
        $metersPerDegreeLatitude = 111320; // meters per degree latitude
        $metersPerDegreeLongitude = 111320 * cos(deg2rad(-7)); // adjust for longitude
        
        $areaInSquareMeters = $areaInSquareDegrees * $metersPerDegreeLatitude * $metersPerDegreeLongitude;
        
        return $areaInSquareMeters;
    }

    /**
     * Format area value for display
     */
    private function formatAreaValue($areaInSquareMeters)
    {
        if ($areaInSquareMeters < 0.01) {
            // Very small areas, show more precision
            return round($areaInSquareMeters, 4);
        } elseif ($areaInSquareMeters < 1) {
            // Small areas, show 3 decimal places
            return round($areaInSquareMeters, 3);
        } elseif ($areaInSquareMeters < 100) {
            // Medium areas, show 2 decimal places
            return round($areaInSquareMeters, 2);
        } else {
            // Large areas, show 1 decimal place
            return round($areaInSquareMeters, 1);
        }
    }
}