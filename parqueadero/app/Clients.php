<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Clients extends Model{
    protected $fillable = ['name', 'address', 'telephone'];

    public function vehicles(){
        return $this->belongsTo('App\Vehicles');
    }
}