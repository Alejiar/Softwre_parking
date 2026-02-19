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

    public function index(Request $request)
    {
        if($request->user()->profile_id == 3){
            $tickets = Tickets::where('venue_id', '=', $request->user()->venue_id)->orderBy('input','desc')->get();
        }else{
            $tickets = Tickets::orderBy('input','desc')->get();
        }

        return $this->sendResponse($tickets->toArray(), 'Tickets retrieved successfully.');
    }

    public function ticketsForDate(Request $request)
    {
        if($request->user()->profile_id == 3){
            $tickets = DB::table('tickets')
            ->where('venue_id','=', $request->user()->venue_id)
            ->whereBetween('input', [$request->date.' 00:00:00', $request->date.' 23:59:59'])
            ->orderBy('input','desc')->get();
        }else{
            $tickets = DB::table('tickets')
            ->whereBetween('input', [$request->date.' 00:00:00', $request->date.' 23:59:59'])
            ->orderBy('input','desc')->get();
        }

        return $this->sendResponse($tickets->toArray(), 'Tickets retrieved successfully.');
    }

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

        $vtickets = Tickets::where('plaque','=',strtoupper($request->plaque))
        ->whereNull('output')->first();

        if($vtickets){
            return $this->sendError('El vehículo ya se ingresó.');
        }

        $request->plaque = strtoupper($request->plaque);
        $tickets = Tickets::create($request->all());

        return $this->sendResponse($tickets->toArray(), 'Ticket created successfully.');
    }

    public function output(Request $request){

        $validator = Validator::make($request->all(), [
            'plaque'=>'required',
            'output'=>'required',
            'simona'=>'required'
        ]);

        if($validator->fails()){
            return $this->sendError('Validation Error.', $validator->errors());
        }

        $tickets = Tickets::where('plaque','=',strtoupper($request->plaque))
        ->whereNull('output')->first();

        if(!$tickets){
            return $this->sendError('El vehículo no ha ingresado.');
        }

        $config = Configurations::where('venue_id','=',$tickets->venue_id)->first();

        $in = new Carbon($tickets->input);
        $out = new Carbon($request->output);
        $diff = $in->diffInMinutes($out);

        $hours = intval($diff/60);
        $minutes = $diff-($hours*60);

        if($tickets->type==1){ // CARRO

            if($hours<1){
                $valor=$config->tariff_car;
            }

            else if($hours<6){

                $validMinutes=explode(":",$config->fraction_minutes);
                $priceFraction=$config->fraction_car;

                if(intval($minutes)<=intval($validMinutes[1]/2)){
                    $priceFraction/=2;
                }
                else if(intval($minutes)<=intval($validMinutes[1])){
                    $priceFraction=$priceFraction;
                }
                else if(intval($minutes)<=intval($validMinutes[1])+intval($validMinutes[1]/2)){
                    $priceFraction=($priceFraction/2)+$priceFraction;
                }

                $valor=$hours*$config->tariff_car;

                if((intval($validMinutes[1])+intval($validMinutes[1]/2))>=$minutes){
                    if($minutes>10){
                        $valor+=$priceFraction;
                    }
                }else{
                    $valor+=$config->tariff_car;
                }

            }

            else if($hours>=6 && $hours<12){
                $valor=$config->day_car;
            }

            else{

                $validMinutes=explode(":",$config->fraction_minutes);
                $aux=intval($hours/12);
                $priceFraction=$config->fraction_car;

                if(intval($minutes)<=intval($validMinutes[1]/2)){
                    $priceFraction/=2;
                }
                else if(intval($minutes)<=intval($validMinutes[1])){
                    $priceFraction=$priceFraction;
                }

                $valor=$aux*$config->day_car;

                if($hours-($aux*12)>=6){
                    $valor+=$config->day_car;
                }else{
                    $valor+=($hours-($aux*12))*$config->tariff_car;
                }

                if($minutes>10){
                    if($validMinutes[1]>=$minutes){
                        $valor+=$priceFraction;
                    }
                    if(($validMinutes[1]/2)>=$minutes){
                        $valor+=$priceFraction/2;
                    }
                }
            }

            if($request->simona=='1'){
                $valor-=$config->tariff_car;
                if($valor<0)$valor=0;
            }

        }else{ // MOTO

            if($hours<1){
                $valor=$config->tariff_motorcycle;
            }else{
                $validMinutes=explode(":",$config->fraction_minutes);

                // 👇 GRACIA 10 MINUTOS
                if($minutes<=10){
                    $valor=$hours*$config->tariff_motorcycle;
                }else{
                    $valor=($hours*$config->tariff_motorcycle)+
                    ($validMinutes[1]>=$minutes?$config->fraction_motorcycle:$config->tariff_motorcycle);
                }
            }

            if($request->simona=='1'){
                $valor-=$config->tariff_motorcycle;
                if($valor<0)$valor=0;
            }
        }

        $tickets->value=$valor;
        $tickets->output=$request->output;
        $tickets->save();

        return $tickets;
    }

    public function barcode($id){

        $ticket=Tickets::with('venue')->find($id);
        $config=Configurations::where('venue_id','=',$ticket->venue_id)->first();
        $value = $ticket->type == 1 ? $config->tariff_car : $config->tariff_motorcycle;


        $value=$ticket->type==1?$config->tariff_car:$config->tariff_motorcycle;
        $time1=explode(":",$ticket->input);

        $barcode=new BarcodeGenerator();
        $barcode->setText("10".strtoupper($ticket->plaque));
        $barcode->setType(BarcodeGenerator::Ean128);
        $barcode->setFontSize(0);
        $code=$barcode->generate();

        return '<h2 style="text-align:center;font-size:18px;margin:0;">ZONA3</h2>
<h4 style="text-align:center;font-size:11px;margin-top:0;">Nit. 39.191.707</h4>
<h4 style="margin:0;text-align:center;font-size:11px;">Calle 31 #31-69</h4>
<h4 style="margin:0;text-align:center;font-size:11px;">Tel: 3235983557 </h4>

<h4 style="margin:0;text-align:center;font-size:11px;">
Horario<br>
Lunes-Viernes de 6 a.m a 09:00 p.m<br>
Sabado 7:30am a 10pm<br>
Domingos-Festivos 9am a 8pm<br>
Domingo con puente 10pm
</h4>

<br>
<h4 style="margin:0;text-align:center;font: size 14px;px;">Hora: $ '.number_format($value,0,",",".").'</h4>
<h4 style="margin:0;margin-top:7%;font-size:14px;">Placa: '.strtoupper($ticket->plaque).'</h4>
<h4 style="margin:0;font-size:12px;">Entrada: '.$time1[0].':'.$time1[1].'</h4>

<p><img src="data:image/png;base64,'.$code.'" /></p>

<h5 style="margin:0;">Condiciones:</h5>

<p style="margin:0;font-size:10px;">
1. El parqueadero no se hace responsable de objetos o valores dejados dentro de los vehículos...<br/>
2. El parqueadero suministra celador día y noche...<br/>
3. Después de retirado el vehículo no admitimos reclamos<br/>
4. El parqueadero no se hace responsable por daños o perdida de cascos.<br/>
5. Solo se entrega el vehículo al portador de este recibo<br/>
6. El cliente que utiliza los servicios del parqueadero acepta las condiciones anteriores.
</p>

<br><br>
<br><br>

<script>window.print();</script>';
    }

    public function invoice($id){

        $ticket=Tickets::with('venue')->find($id);
        $time1=explode(":",$ticket->input);
        $time2=explode(":",$ticket->output);

        return '<h2 style="text-align:center;font-size:18px;margin:0;">ZONA3</h2>
<h4 style="text-align:center;font-size:11px;margin-top:0;">Nit. 39.191.707</h4>
<h4 style="margin:0;text-align:center;font-size:11px;">Calle 31 #31-69</h4>
<h4 style="margin:0;text-align:center;font-size:11px;">Tel: 3235983557 </h4>

<h4 style="margin:0;text-align:center;font-size:11px;">
Horario<br>
Lunes-Viernes de 6 a.m a 09:00 p.m<br>
Sabado 7:30am a 10pm<br>
Domingos-Festivos 9am a 8pm<br>
Domingo con puente 10pm
</h4>
<br>
<h4 style="margin:0;font-size:16px;">Valor: $ '.number_format($ticket->value,0,",",".").'</h4>
<h4 style="margin:0;margin: top 7px;%;font-size:14px;">Placa: '.strtoupper($ticket->plaque).'</h4>
<h4 style="margin:0;font-size:12px;">Entrada: '.$time1[0].':'.$time1[1].'</h4>
<h4 style="margin:0;font-size:12px;">Salida: '.$time2[0].':'.$time2[1].'</h4>


<script>window.print();</script>';
    }

    public function closing(Request $request){
        $balance=DB::table('tickets')
        ->where('venue_id','=',$request->venue_id)
        ->whereBetween('input',[$request->ini,$request->fin])
        ->sum('value');

        return $this->sendResponse(
            ['total'=>number_format($balance,0,",",".")],
            'Ticket updated successfully.'
        );
    }

}

