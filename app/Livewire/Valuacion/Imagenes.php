<?php

namespace App\Livewire\Valuacion;

use App\Models\File;
use App\Models\Avaluo;
use Livewire\Component;
use Illuminate\Support\Str;
use Livewire\Attributes\On;
use Livewire\WithFileUploads;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class Imagenes extends Component
{
    use WithFileUploads;

    public $encabezado;
    public $fachada;
    public $foto2;
    public $foto3;
    public $foto4;
    public $macrolocalizacion;
    public $microlocalizacion;
    public $poligonoDwg;
    public $poligonoImagen;
    public $anexo;
    public $observaciones;

    public $predio;
    public $avaluo;
    public $avaluo_id;

    protected function rules(){
        return [
            'fachada' => ['nullable','image','max:5000','mimes:jpeg,png,jpg'],
            'foto2' => ['nullable','image','max:5000','mimes:jpeg,png,jpg'],
            'foto3' => ['nullable','image','max:5000','mimes:jpeg,png,jpg'],
            'foto4' => ['nullable','image','max:5000','mimes:jpeg,png,jpg'],
            'macrolocalizacion' => ['nullable','image','max:5000','mimes:jpeg,png,jpg'],
            'microlocalizacion' => ['nullable','image','max:5000','mimes:jpeg,png,jpg'],
            'poligonoDwg' => ['nullable','mimes:dwg'],
            'poligonoImagen' => ['nullable','image','max:5000','mimes:jpeg,png,jpg'],
            'predio' => 'required',
            'anexo' => 'nullable|mimes:pdf',
            'avaluo.observaciones' => 'nullable',
         ];
    }

    protected $messages = [
        'predio.required' => 'Primero debe cargar el avalúo'
    ];

    protected $validationAttributes  = [
        'predio.avaluo.observaciones' => 'observaciones',
    ];

    #[On('cargarAvaluo')]
    public function cargarAvaluo($id){

        $this->avaluo = Avaluo::with(
                                 'fachada', 'foto2', 'foto3', 'foto4',
                                 'macrolocalizacion', 'microlocalizacion',
                                 'poligonoImagen', 'poligonoDwg', 'anexo'
                                )
                                ->find($id);

        $this->predio = $this->avaluo->predio;

    }

    public function procesarImagen($imagen, $descripcion){

        $file = $this->avaluo->imagenes()
                        ->where('descripcion' , $descripcion)
                        ->first();

        $url = Str::random(40) . '.' . $imagen->getClientOriginalExtension();

        if(app()->isProduction()){

            Storage::disk('s3')->putFileAs('peritos_externos/imagenes/', $imagen, $url, 'private');

        }else{

            $url = $imagen->store('/', 'avaluos');

        }

        if(!$file)

            File::create([
                        'fileable_type' => 'App\Models\Avaluo',
                        'fileable_id' => $this->avaluo->id,
                        'url' => $url,
                        'descripcion' => $descripcion
                        ]);

        else{

            if(app()->isProduction()){

                Storage::disk('s3')->delete('peritos_externos/imagenes/' . $file->url);

            }else{

                Storage::disk('avaluos')->delete($file->url);

            }

            $file->update(['url' => $url]);

        }

    }

    public function guardar(){

        $this->validate();

        try {

            DB::transaction(function () {

                /* if($this->encabezado){

                    $this->procesarImagen($this->encabezado, )

                } */

                if($this->fachada){

                    $this->procesarImagen($this->fachada,'fachada');

                }

                if($this->foto2){

                    $this->procesarImagen($this->foto2,'foto2');

                }

                if($this->foto3){

                    $this->procesarImagen($this->foto3,'foto3');

                }

                if($this->foto4){

                    $this->procesarImagen($this->foto4,'foto4');

                }

                if($this->macrolocalizacion){

                    $this->procesarImagen($this->macrolocalizacion,'macrolocalizacion');

                }

                if($this->microlocalizacion){

                    $this->procesarImagen($this->microlocalizacion,'microlocalizacion');

                }

                if($this->poligonoImagen){

                    $this->procesarImagen($this->poligonoImagen,'poligonoImagen');

                }

                if($this->poligonoDwg){

                    $this->procesarImagen($this->poligonoDwg,'poligonoDwg');

                }

                if($this->anexo){

                    $this->procesarImagen($this->anexo,'anexo');

                }

                $this->avaluo->save();

                $this->avaluo->audits()->latest()->first()->update(['tags' => 'Actualizó imágenes']);

            });

            $this->dispatch('mostrarMensaje', ['success', "La información se guardó con éxito."]);

        } catch (\Throwable $th) {

            Log::error("Error al guardar imagenes de avaluo por el usuario: (id: " . auth()->user()->id . ") " . auth()->user()->name . ". " . $th);
            $this->dispatch('mostrarMensaje', ['error', "Hubo un error."]);
        }

    }

    public function mount(){

        if($this->avaluo_id){

            $this->avaluo = Avaluo::with(
                                 'fachada', 'foto2', 'foto3', 'foto4',
                                 'macrolocalizacion', 'microlocalizacion',
                                 'poligonoImagen', 'poligonoDwg', 'anexo'
                                )
                                ->find($this->avaluo_id);

            $this->predio = $this->avaluo->predio;

        }

    }

    public function render()
    {
        return view('livewire.valuacion.imagenes');
    }

}
