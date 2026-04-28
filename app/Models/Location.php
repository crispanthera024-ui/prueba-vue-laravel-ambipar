<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Location extends Model
{
    protected $fillable = [
       'label', 
       'latitude',
       'longitude',
       'source_type',
       'raw_input'
    ];


    
}
