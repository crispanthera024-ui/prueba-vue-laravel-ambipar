<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Routes extends Model
{
    protected $fillable = [
        'location_id',
        'destination_id',
        'total_distance',
        'total_duration',
        'route_segments',
        'status'
    ];


    public function location()
    {
        return $this->belongsTo(Location::class, 'location_id');
    }

    public function destination()
    {
        return $this->belongsTo(Location::class, 'destination_id');
    }


    public function routeSegments()
    {
        return $this->hasMany(RouteSegment::class, 'route_id');
    }
}
