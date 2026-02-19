<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Venues extends Model
{
    protected $fillable = ['name', 'address', 'telephone'];

    public function user(){
   		return $this->hasMany('User');
	}
}
