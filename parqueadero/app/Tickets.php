<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Tickets extends Model
{
    protected $fillable = [ 'plaque', 'input', 'output', 'value', 'venue_id', 'type'];
    protected $hidden = [
       
    ];

    public function venue(){
        return $this->belongsTo('App\Venues');
    }
}