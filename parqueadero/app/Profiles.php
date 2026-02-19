<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Profiles extends Model
{
    protected $fillable = ['name'];

    public function user(){
   		return $this->hasMany('User');
	}
}
