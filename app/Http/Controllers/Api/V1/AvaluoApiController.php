<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Avaluo;
use App\Http\Controllers\FirmaElectronicaController;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use App\Http\Requests\AvaluoRequest;
use App\Http\Resources\AvaluoResource;
use App\Http\Requests\AsociarAvisoRequest;
use App\Http\Requests\ConciliarPredioRequest;
use App\Http\Requests\ConsultarAvaluosConcilar;
use App\Http\Resources\AvaluosConcilarResource;
use App\Http\Resources\AvaluoCartografiaResource;
use App\Http\Requests\ConsultarCartografiaRequest;
use App\Models\FirmaElectronica;
use App\Traits\GuardarEnS3Trait;

class AvaluoApiController extends Controller
{

    use GuardarEnS3Trait;

    public function consultarAvaluo(AvaluoRequest $request){

        $validated = $request->validated();

        $avaluo = Avaluo::with('predio.colindancias')
                            ->where('año', $validated['año'])
                            ->where('folio', $validated['folio'])
                            ->where('usuario', $validated['usuario'])
                            ->first();

        if(!$avaluo){

            return response()->json([
                'error' => "No se encontró el avalúo.",
            ], 404);

        }

        if(! in_array($avaluo->estado, ['concluido', 'operado'])){

            return response()->json([
                'error' => "El avalúo debe estar concluido, solicite al valuador lo concluya.",
            ], 401);

        }

        $avaluo->load('predio.propietarios.persona');

        return (new AvaluoResource($avaluo))->response()->setStatusCode(200);

    }

    public function consultarAvaluoId(Request $request){

        $validated = $request->validate(['id' => 'required|numeric|min:1']);

        $avaluo = Avaluo::with('predio.colindancias', 'predio.propietarios.persona')->find($validated['id']);

        if(!$avaluo){

            return response()->json([
                'error' => "No se encontró el avalúo.",
            ], 404);

        }

        if(! in_array($avaluo->estado, ['concluido', 'operado'])){

            return response()->json([
                'error' => "El avalúo debe estar concluido, solicite al valuador lo concluya.",
            ], 401);

        }

        return (new AvaluoResource($avaluo))->response()->setStatusCode(200);

    }

    public function reactivarAvaluo(Request $request){

        $validated = $request->validate(['id' => 'required|numeric|min:1']);

        $avaluo = Avaluo::find($validated['id']);

        if(!$avaluo){

            return response()->json([
                'error' => "No se encontró el avalúo.",
            ], 404);

        }

        try {

            DB::transaction(function () use($avaluo){

                $avaluo->update(['estado' => 'nuevo', 'actualizado_por' => auth()->id()]);

                $firmas_electronicas = FirmaElectronica::where('estado', 'activo')->where('avaluo_id', $avaluo->id)->get();

                foreach ($firmas_electronicas as $firma) {

                    $firma->update(['estado' => 'cancelado']);

                }

            });

            return response()->json([
                'data' => "Reactivación exitosa.",
            ], 200);

        } catch (\Throwable $th) {

            return response()->json([
                'error' => "Error al reactivar el avalúo.",
            ], 500);

        }

    }

    public function operarAvaluo(Request $request){

        $validated = $request->validate(['id' => 'required|numeric|min:1', 'entidad' => 'required|string']);

        $avaluo = Avaluo::find($validated['id']);

        if(!$avaluo){

            return response()->json([
                'error' => "No se encontró el avalúo.",
            ], 404);

        }

        try {

            $avaluo->update(['estado' => 'operado', 'entidad' => $validated['entidad'], 'actualizado_por' => auth()->id()]);

            return response()->json([
                'data' => "Operación exitosa.",
            ], 200);

        } catch (\Throwable $th) {

            return response()->json([
                'error' => "Error al operar el avalúo.",
            ], 500);

        }

    }

    public function revertirAvaluo(Request $request){

        $validated = $request->validate(['id' => 'required|numeric|min:1']);

        $avaluo = Avaluo::find($validated['id']);

        if(!$avaluo){

            return response()->json([
                'error' => "No se encontró el avalúo.",
            ], 404);

        }

        try {

            $avaluo->update(['estado' => 'concluido', 'actualizado_por' => auth()->id()]);

            return response()->json([
                'data' => "Operación exitosa.",
            ], 200);

        } catch (\Throwable $th) {

            return response()->json([
                'error' => "Error al operar el avalúo.",
            ], 500);

        }

    }

    public function generarPdf(Request $request){

        $validated = $request->validate(['id' => 'required|numeric|min:1']);

        $avaluo = Avaluo::find($validated['id']);

        try {

            if($avaluo->pdf){

                if(app()->isProduction()){

                    return response()->json([
                        'data' => [
                            'pdf' => Storage::disk('s3')->temporaryUrl(config('services.ses.ruta_pdfs') . $avaluo->pdf->url, now()->addMinutes(10))
                        ]
                    ], 200);

                }else{

                    return response()->json([
                        'data' => [
                            'pdf' => Storage::disk('pdfs')->url($avaluo->pdf->url)
                        ]
                    ], 200);

                }

            }else{

                $pdf = (new FirmaElectronicaController())->reimprimirAvaluo($avaluo->firmaElectronica);

                $this->guardarEnS3($avaluo, $pdf);

                $avaluo->refresh();

                if(app()->isProduction()){

                    return response()->json([
                        'data' => [
                            'pdf' => Storage::disk('s3')->temporaryUrl(config('services.ses.ruta_pdfs') . $avaluo->pdf->url, now()->addMinutes(10))
                        ]
                    ], 200);

                }else{

                    return response()->json([
                        'data' => [
                            'pdf' => Storage::disk('pdfs')->url($avaluo->pdf->url)
                        ]
                    ], 200);

                }

            }

        } catch (\Throwable $th) {

            Log::error("Error al generar pdf desde SGC en Lína." . $th);

            return response()->json([
                'error' => 'Hubo un error al generar el pdf.',
            ], 500);

        }

    }

    public function consultarCartografia(ConsultarCartografiaRequest $request){

        $validated = $request->validated();

        $avaluos = Avaluo::with('imagenes', 'creadoPor:id,name', 'requerimientos')
                            ->where('estado', 'operado')
                            ->where('cartografia_validada', false)
                            ->when(isset($validated['año']), fn($q) => $q->where('año', $validated['año']))
                            ->when(isset($validated['folio']), fn($q) => $q->where('folio', $validated['folio']))
                            ->when(isset($validated['usuario']), fn($q) => $q->where('usuario', $validated['usuario']))
                            ->orderBy('id', 'desc')
                            ->paginate($validated['pagination'], ['*'], 'page', $validated['pagina']);

        return AvaluoCartografiaResource::collection($avaluos)->response()->setStatusCode(200);

    }

    public function consultarAvaluosConciliar(ConsultarAvaluosConcilar $request){

        $validated = $request->validated();

        $avaluos = Avaluo::with(
                                'creadoPor:id,name',
                                'predio:id,estado,region_catastral,municipio,zona_catastral,localidad,sector,manzana,predio,edificio,departamento,oficina,tipo_predio,numero_registro,lat,lon,xutm,yutm,zutm',
                                'requerimientos')
                            ->whereHas('predio', function($q){
                                $q->whereIn('sector', [88,99]);
                            })
                            ->when(isset($validated['año']), fn($q) => $q->where('año', $validated['año']))
                            ->when(isset($validated['folio']), fn($q) => $q->where('folio', $validated['folio']))
                            ->when(isset($validated['usuario']), fn($q) => $q->where('usuario', $validated['usuario']))
                            ->when(
                                    isset($validated['localidad']) &&
                                    isset($validated['oficina']) &&
                                    isset($validated['t_predio']) &&
                                    isset($validated['registro']),
                            function($q) use($validated){
                                $q->whereHas('predio', function($q) use($validated){
                                    $q->where('localidad', $validated['localidad'])
                                        ->where('oficina', $validated['oficina'])
                                        ->where('tipo_predio', $validated['t_predio'])
                                        ->where('numero_registro', $validated['registro']);
                                });
                            })
                            ->when(
                                    isset($validated['oficina']),
                            function($q) use($validated){
                                $q->whereHas('predio', function($q) use($validated){
                                    $q->where('oficina', $validated['oficina']);
                                });
                            })
                            ->orderBy('id', 'desc')
                            ->paginate($validated['pagination'], ['*'], 'page', $validated['pagina']);

        return AvaluosConcilarResource::collection($avaluos)->response()->setStatusCode(200);

    }

    public function validarCartografia(Request $request){

        $validated = $request->validate(['id' => 'required|numeric|min:1']);

        $avaluo = Avaluo::find($validated['id']);

        if(!$avaluo){

            return response()->json([
                'error' => "No se encontró el avalúo.",
            ], 404);

        }

        try {

            $avaluo->update(['cartografia_validada' => true]);

            return response()->json([
                'data' => "Operación exitosa.",
            ], 200);

        } catch (\Throwable $th) {

            Log::error("Error al validar la cartografía." . $th);

            return response()->json([
                'error' => "Error al validar la cartografía.",
            ], 500);

        }

    }

    public function conciliarPredio(ConciliarPredioRequest $request){

        $validated = $request->validated();

        $avaluo = Avaluo::find($validated['id']);

        if(!$avaluo){

            return response()->json([
                'error' => "No se encontró el avalúo.",
            ], 404);

        }

        try {

            DB::transaction(function () use($avaluo, $validated){

                $avaluo->predio->update([
                    'sector' => $validated['sector'],
                    'manzana' => $validated['manzana'],
                    'predio' => $validated['predio'],
                    'edificio' => $validated['edificio'],
                    'departamento' => $validated['departamento'],
                ]);

                $avaluo->update(['estado' => 'nuevo', 'actualizado_por' => auth()->id()]);

            });

            return response()->json([
                'data' => "Operación exitosa.",
            ], 200);

        } catch (\Throwable $th) {

            Log::error("Error al conciliar predio." . $th);

            return response()->json([
                'error' => "Error al conciliar predio.",
            ], 500);

        }

    }

    public function asociarAviso(AsociarAvisoRequest $request){

        $validated = $request->validated();

        $avaluo = Avaluo::find($validated['avaluo_id']);

        if(!$avaluo){

            return response()->json([
                'error' => "No se encontró el avalúo.",
            ], 404);

        }

        try {

            $avaluo->update([
                'entidad' => $validated['entidad'],
                'actualizado_por' => auth()->id()
            ]);

            return response()->json([
                'entidad' => $validated['entidad'],
            ], 200);

        } catch (\Throwable $th) {

            Log::error("Error al validar la cartografía." . $th);

            return response()->json([
                'error' => "Error al validar la cartografía.",
            ], 500);

        }

    }

}
