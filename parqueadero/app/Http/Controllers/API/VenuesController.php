<?php


namespace App\Http\Controllers\API;


use Illuminate\Http\Request;
use App\Http\Controllers\API\BaseController as BaseController;
use App\Venues;
use Validator;


class VenuesController extends BaseController
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $venues = Venues::all();


        return $this->sendResponse($venues->toArray(), 'Venues retrieved successfully.');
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
            'name' => 'required',
            'address' => 'required',
            'telephone' => 'required',
        ]);


        if($validator->fails()){
            return $this->sendError('Validation Error.', $validator->errors());       
        }


        $venues = Venues::create($input);


        return $this->sendResponse($venues->toArray(), 'Venue created successfully.');
    }


    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $venues = Venues::find($id);


        if (is_null($venues)) {
            return $this->sendError('Venue not found.');
        }


        return $this->sendResponse($venues->toArray(), 'Venue retrieved successfully.');
    }


    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Venues $venues)
    {
        $input = $request->all();


        $validator = Validator::make($input, [
            'name' => 'required',
            'address' => 'required',
            'telephone' => 'required',
        ]);


        if($validator->fails()){
            return $this->sendError('Validation Error.', $validator->errors());       
        }


        $venues = Venues::find($input['id']);
        $venues->name = $input['name'];
        $venues->address = $input['address'];
        $venues->telephone = $input['telephone'];

        $venues->save();


        return $this->sendResponse($venues->toArray(), 'Venue updated successfully.');
    }


    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy(int $id)
    {
        $venues = Venues::find($id);
        $venues->delete();


        return $this->sendResponse($venues->toArray(), 'Venue deleted successfully.');
    }
}