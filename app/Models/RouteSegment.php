<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RouteSegment extends Model
{
    protected $table = 'route_segments';
    protected $fillable = [
        'route_id',
        'segment_order',
        'start_location_id',
        'end_location_id',
        'distance',
        'duration',
        'metadata'
    ];

    public function route()
    {
        return $this->belongsTo(Routes::class, 'route_id');
    }

    public function startLocation()
    {
        return $this->belongsTo(Location::class, 'start_location_id');
    }

    public function endLocation()
    {
        return $this->belongsTo(Location::class, 'end_location_id');
    }
}
