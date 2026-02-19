<?php

use Illuminate\Http\Request;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::middleware('auth:api')->get('/user', function (Request $request) {
    return $request->user();
});

Route::post('register', 'API\RegisterController@register');
Route::get('print/{id}', 'API\TicketsController@barcode');
Route::get('invoice/{id}', 'API\TicketsController@invoice');
  
Route::middleware('auth:api')->group( function () {
	Route::resource('venues', 'API\VenuesController');
	Route::resource('profiles', 'API\ProfilesController');
	Route::resource('tickets', 'API\TicketsController');
	Route::resource('config', 'API\ConfigurationsController');
	Route::get('users/list', 'API\RegisterController@_list');
	Route::put('tickets', 'API\TicketsController@output');
	Route::post('ticketsdate', 'API\TicketsController@ticketsForDate');
	Route::post('closing', 'API\TicketsController@closing');
});
