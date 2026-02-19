<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Vehicles extends Model{
    protected $fillable = ['plaque', 'value', 'telephone'];

    public function vehicles(){
        return $this->belongsTo('App\Vehicles');
    }
}