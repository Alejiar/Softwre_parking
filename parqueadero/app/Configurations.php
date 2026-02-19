<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Configurations extends Model
{
    protected $fillable = ['tariff_car', 'tariff_motorcycle', 'fraction_car', 'fraction_motorcycle', 'fraction_minutes', 'venue_id', 'day_car', 'day_motorcycle'];

    public function venue(){
        return $this->belongsTo('App\Venues');
    }
}