<?php


namespace App\Http\Controllers\API;


use Illuminate\Http\Request;
use App\Http\Controllers\API\BaseController as BaseController;
use App\Configurations;
use Validator;


class ConfigurationsController extends BaseController
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $configurations = Configurations::with('venue')->get();


        return $this->sendResponse($configurations->toArray(), 'Configurations retrieved successfully.');
    }


    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $input = $request->all();


        $validator = Validator::make($input, [
            'tariff_car' => 'required',
            'tariff_motorcycle' => 'required',
            'fraction_car' => 'required',
            'fraction_motorcycle' => 'required',
            'fraction_minutes' => 'required',
            'venue_id' => 'required',
            'day_car' => 'required', 
            'day_motorcycle' => 'required',
        ]);


        if($validator->fails()){
            return $this->sendError('Validation Error.', $validator->errors());       
        }


        $configurations = Configurations::create($input);


        return $this->sendResponse($configurations->toArray(), 'Configuration created successfully.');
    }


    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $configurations = Configurations::find($id);


        if (is_null($configurations)) {
            return $this->sendError('Configuration not found.');
        }


        return $this->sendResponse($configurations->toArray(), 'Configuration retrieved successfully.');
    }


    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        $input = $request->all();


         $validator = Validator::make($input, [
            'tariff_car' => 'required',
            'tariff_motorcycle' => 'required',
            'fraction_car' => 'required',
            'fraction_motorcycle' => 'required',
            'fraction_minutes' => 'required',
            'venue_id' => 'required',
            'day_car' => 'required', 
            'day_motorcycle' => 'required',
        ]);


        if($validator->fails()){
            return $this->sendError('Validation Error.', $validator->errors());       
        }

		$configurations = Configurations::find($id);        

        $configurations->tariff_car = $input['tariff_car'];
        $configurations->tariff_motorcycle = $input['tariff_motorcycle'];
        $configurations->fraction_car = $input['fraction_car'];
        $configurations->fraction_motorcycle = $input['fraction_motorcycle'];
        $configurations->fraction_minutes = $input['fraction_minutes'];
        $configurations->venue_id = $input['venue_id'];
        $configurations->day_car = $input['day_car'];
        $configurations->day_motorcycle = $input['day_motorcycle'];
        $configurations->save();


        return $this->sendResponse($configurations->toArray(), 'Configuration updated successfully.');
    }


    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $configurations = Configurations::find($id);     
        $configurations->delete();
        return $this->sendResponse($configurations->toArray(), 'Configuration deleted successfully.');
    }
}