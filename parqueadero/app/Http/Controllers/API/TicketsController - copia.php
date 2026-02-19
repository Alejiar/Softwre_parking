<?php


namespace App\Http\Controllers\API;


use Illuminate\Http\Request;
use App\Http\Controllers\API\BaseController as BaseController;
use App\Tickets;
use App\Configurations;
use Validator;
use CodeItNow\BarcodeBundle\Utils\BarcodeGenerator;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;


class TicketsController extends BaseController
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        if($request->user()->profile_id == 3){
            $tickets = Tickets::where('venue_id', '=', $request->user()->venue_id)->orderBy('input','desc')->get();
        }
        else{
            $tickets = Tickets::orderBy('input','desc')->get();
        }

        return $this->sendResponse($tickets->toArray(), 'Tickets retrieved successfully.');
    }

    public function ticketsForDate(Request $request)
    {
        if($request->user()->profile_id == 3){
            $tickets = DB::table('tickets')->where('venue_id','=', $request->user()->venue_id)->whereBetween('input', [$request->date.' 00:00:00', $request->date. ' 23:59:59'])->orderBy('input','desc')->get();

            //$tickets = Tickets::where('venue_id', '=', $request->user()->venue_id)->orderBy('input','desc')->get();
        }
        else{
            $tickets = DB::table('tickets')->whereBetween('input', [$request->date.' 00:00:00', $request->date. ' 23:59:59'])->orderBy('input','desc')->get();

            //$tickets = Tickets::orderBy('input','desc')->get();
        }

        return $this->sendResponse($tickets->toArray(), 'Tickets retrieved successfully.');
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
            'plaque' => 'required',
            'input' => 'required',
            'venue_id' => 'required',
            'type' => 'required',
        ]);


        if($validator->fails()){
            return $this->sendError('Validation Error.', $validator->errors());       
        }

        $vtickets = Tickets::where('plaque', '=', strtoupper($request->plaque))->whereNull('output')->first();
        if($vtickets){
            return $this->sendError('El vehículo ya se ingresó.');
        }
        $request->plaque = strtoupper($request->plaque);
        $input = $request->all();
        $tickets = Tickets::create($input);
        return $this->sendResponse($tickets->toArray(), 'Ticket created successfully.');
    }

    public function output(Request $request){
        $input = $request->all();
        $validator = Validator::make($input, [
            'plaque' => 'required',
            'output' => 'required',
            'simona' => 'required'
        ]);
        if($validator->fails()){
            return $this->sendError('Validation Error.', $validator->errors());       
        }
        $tickets = Tickets::where('plaque', '=', strtoupper($request->plaque))->whereNull('output')->first();
        if(!$tickets){
            return $this->sendError('El vehículo no ha ingresado.');
        }
        $config = Configurations::where('venue_id', '=', $tickets->venue_id)->first();
        $in = new Carbon($tickets->input);
        $out = new Carbon($request->output);
        $diff = $in->diffInMinutes($out); 
        $hours = intval($diff / 60);
        $minutes = $diff - ($hours * 60);
        if($tickets->type == 1){
            if($hours < 1){
                $valor = $config->tariff_car;
            }
            else if($hours < 6){ 
                $minutes = $diff - ($hours * 60);
                $validMinutes = explode(":",$config->fraction_minutes);
                $priceFraction = $config->fraction_car; 
                if(intval($minutes) <= intval($validMinutes[1]/2)){
                    $priceFraction = $priceFraction / 2;
                }
                else if(intval($minutes) <= intval($validMinutes[1])){
                    $priceFraction = $priceFraction;
                }
                else if(intval($minutes) <= (intval($validMinutes[1]) + intval($validMinutes[1]/2))){
                    $priceFraction = ($priceFraction / 2) + $priceFraction; 
                }
                $valor = $hours * $config->tariff_car;
                if((intval($validMinutes[1]) + intval($validMinutes[1]/2)) >= $minutes){
                    if($minutes > 5){
                        $valor = $valor + $priceFraction; 
                    }
                }
                else{
                    $valor = $valor + $config->tariff_car;
                }
            }
            else if ($hours >= 6 && $hours < 12){
                $valor = $config->day_car;
            }
            else{
                $minutes = $diff - ($hours * 60);
                $validMinutes = explode(":",$config->fraction_minutes);
                $aux = intval($hours / 12);
                $priceFraction = $config->fraction_car; 
                if(intval($minutes) <= intval($validMinutes[1]/2)){
                    $priceFraction = $priceFraction / 2;
                }
                else if(intval($minutes) <= intval($validMinutes[1])){
                    $priceFraction = $priceFraction ;
                }
                $valor = $aux * $config->day_car;
                if($hours - ($aux * 12) >= 6){
                    $valor = $valor + $config->day_car;
                }
                else{
                    $valor = $valor + ($hours - ($aux * 12)) * $config->tariff_car;
                }
                if($minutes > 5){
                    if($validMinutes[1] >= $minutes){
                        $valor = $valor + $priceFraction; 
                    }
                    if(($validMinutes[1]/2) >= $minutes){
                        $valor = $valor + $priceFraction/2; 
                    }
                }
            }
            if($request->simona == '1'){
                $valor = $valor - $config->tariff_car;
                if($valor < 0){
                    $valor = 0;
                }
            }
        }
        else{
            if($hours < 1){
                $valor = $config->tariff_motorcycle;
            }
            else{
                $minutes = $diff - ($hours * 60);
                $validMinutes = explode(":",$config->fraction_minutes);
                $valor = ($hours * $config->tariff_motorcycle) + ($validMinutes[1] >= $minutes ?  $config->fraction_motorcycle :  $config->tariff_motorcycle);
            }
            if($request->simona == '1'){
                $valor = $valor - $config->tariff_motorcycle;
                if($valor < 0){
                    $valor = 0;
                }
            }
        }

        $tickets->value = $valor;
        $tickets->output = $request->output; 
        $tickets->save();
        return $tickets;
    }


    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $tickets = Tickets::find($id);


        if (is_null($tickets)) {
            return $this->sendError('Ticket not found.');
        }


        return $this->sendResponse($tickets->toArray(), 'Ticket retrieved successfully.');
    }


    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Tickets $tickets)
    {
        $input = $request->all();


        $validator = Validator::make($input, [
            'name' => 'required',
        ]);


        if($validator->fails()){
            return $this->sendError('Validation Error.', $validator->errors());       
        }


        $tickets->name = $input['name'];
        $tickets->save();


        return $this->sendResponse($tickets->toArray(), 'Ticket updated successfully.');
    }


    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy(Tickets $tickets)
    {
        $tickets->delete();
        return $this->sendResponse($tickets->toArray(), 'Ticket deleted successfully.');
    }

    /*public function barcode2($id){
        $ticket = Tickets::with('venue')->find($id);
        $time1 = explode(":",$ticket->input);
        return '<h2 style="text-align: center;font-size: 18px;margin: 0;">ZONA3</h2><h4 style="text-align: center;font-size: 11px;margin-top: 0;">Nit. 15.383.609-2</h4><h4 style="margin: 0;text-align: center;font-size: 11px;">'.$ticket->venue->address.'</h4><h4 style="margin: 0;text-align: center;font-size: 11px;"> Tel: 321 612 2708</h4><h4 style="margin: 0;text-align: center;font-size: 11px;">Horario de 7:00 a.m a 10:00 p.m</h4><h4 style="margin: 0;margin-top:7%;font-size: 14px;">Placa: '.strtoupper($ticket->plaque).'</h4><h4 style="margin: 0;font-size: 12px;">Entrada: '.$time1[0].':'.$time1[1].'</h4><br/><h5 style="margin: 0;">Condiciones:</h5><p  style="margin: 0;font-size: 10px;">1. El parqueadero no se hace responsable de objetos o valores dejados dentro de los vehículos, ni las fallas mecánicas que les ocurra.<br/>2. El parqueadero suministra celador día y noche para la vigilacia de los deterioros o daños ocurridos como consecuencia de incendio, terremoto o eventos que impliquen fuerza mayor o caso fortuito; por lo tanto recomendamos a nuestros clientes tener sus vehículos asegurados en compañias de seguros que cubran estos riesgos <br/>3. Después de retirado el vehículo no admitimos reclamos <br/> 4. El parqueadero no se hace responsable por daños o perdida de cascos.<br/> 5. Solo se entrega el vehículo al portador de este recibo <br/> 6. El cliente que utiliza los servicios del parqueadero acepta las condiciones anteriores.</p><script>window.print();</script>';
    }*/

    public function barcode($id){
        $ticket = Tickets::with('venue')->find($id);
        $config = Configurations::where('venue_id', '=', $ticket->venue_id)->first();
        $value = $ticket->type == 1 ? $config->tariff_car : $config->tariff_motorcycle; 
        $time1 = explode(":",$ticket->input);
        $barcode = new BarcodeGenerator();
        $barcode->setText("10".strtoupper($ticket->plaque));
        $barcode->setType(BarcodeGenerator::Ean128);
        $barcode->setFontSize(0);
        $code = $barcode->generate();
        return '<h2 style="text-align: center;font-size: 18px;margin: 0;">ZONA3</h2><h4 style="text-align: center;font-size: 11px;margin-top: 0;">Nit. 1.040.044.862</h4><h4 style="margin: 0;text-align: center;font-size: 11px;">Calle 31 #31-69</h4><h4 style="margin: 0;text-align: center;font-size: 11px;"> Tel: 321 612 2708</h4><h4 style="margin: 0;text-align: center;font-size: 11px;">Horario<br>Lunes-Viernes de 6 a.m a 09:00 p.m<br>Sabado 7:30am a 10pm<br>Domingos-Festivos 9am a 8pm<br>Domingo con puente 10pm</h4><br><h4 style="margin: 0;text-align: center;font-size: 11px;">Hora: $ '.$value.'</h4><h4 style="margin: 0;margin-top:7%;font-size: 14px;">Placa: '.strtoupper($ticket->plaque).'</h4><h4 style="margin: 0;font-size: 12px;">Entrada: '.$time1[0].':'.$time1[1].'</h4><p><img src="data:image/png;base64,'.$code.'" /></p><h5 style="margin: 0;">Condiciones:</h5><p  style="margin: 0;font-size: 10px;">1. El parqueadero no se hace responsable de objetos o valores dejados dentro de los vehículos, ni las fallas mecánicas que les ocurra.<br/>2. El parqueadero suministra celador día y noche para la vigilacia de los deterioros o daños ocurridos como consecuencia de incendio, terremoto o eventos que impliquen fuerza mayor o caso fortuito; por lo tanto recomendamos a nuestros clientes tener sus vehículos asegurados en compañias de seguros que cubran estos riesgos <br/>3. Después de retirado el vehículo no admitimos reclamos <br/> 4. El parqueadero no se hace responsable por daños o perdida de cascos.<br/> 5. Solo se entrega el vehículo al portador de este recibo <br/> 6. El cliente que utiliza los servicios del parqueadero acepta las condiciones anteriores.</p><script>window.print();</script>';
    }

    public function invoice($id){
        $ticket = Tickets::with('venue')->find($id);
        $time1 = explode(":",$ticket->input);
        $time2 = explode(":",$ticket->output);
        return '<h2 style="text-align: center;font-size: 18px;margin: 0;">ZONA3</h2><h4 style="text-align: center;font-size: 12px;margin-top: 0;">Nit. 1.040.044.862</h4><h4 style="margin: 0;text-align: center;font-size: 12px;">Calle 31 #31-69</h4><h4 style="margin: 0;text-align: center;font-size: 12px;"> Tel: 311 343 6508</h4><h4 style="margin: 0;text-align: center;font-size: 12px;">Horario de 7:00 a.m a 8:00 p.m</h4><h4 style="margin: 0;margin-top:7%;font-size: 14px;">Placa: '.strtoupper($ticket->plaque).'</h4><h4 style="margin: 0;font-size: 12px;">Entrada: '.$time1[0].':'.$time1[1].'</h4><h4 style="margin: 0;font-size: 12px;">Salida: '.$time2[0].':'.$time2[1].'</h4><h4 style="margin: 0;font-size: 16px;">Valor: $ '.number_format($ticket->value,0,",",".").'</h4><br/><script>window.print();</script>';
    }

    public function closing(Request $request){
        $balance = DB::table('tickets')->where('venue_id','=',$request->venue_id)->whereBetween('input', [$request->ini, $request->fin])->sum('value');
        return $this->sendResponse(array('total'=>number_format($balance,0,",",".")), 'Ticket updated successfully.');
    }
}