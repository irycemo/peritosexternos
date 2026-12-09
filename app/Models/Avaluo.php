<?php

namespace App\Models;

use App\Models\Bloque;
use App\Models\File;
use App\Models\FirmaElectronica;
use App\Models\Predio;
use App\Models\Requerimiento;
use App\Models\Revision;
use App\Traits\ModelosTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use OwenIt\Auditing\Contracts\Auditable;

class Avaluo extends Model implements Auditable
{

    use ModelosTrait;
    use \OwenIt\Auditing\Auditable;

    protected $guarded = ['id', 'created_at', 'updated_at'];

    public static function boot() {

        parent::boot();

        static::creating(function($model){

            foreach ($model->attributes as $key => $value) {

                if(is_null($value)) continue;

                $model->{$key} = trim($value);

                $model->{$key} = $value === '' ? null : $value;
            }

            $model->uuid = (string)Str::uuid();

        });

        static::updating(function($model){

            foreach ($model->attributes as $key => $value) {

                if(is_null($value)) continue;

                $model->{$key} = trim($value);

                $model->{$key} = $value === '' ? null : $value;
            }

        });

    }

    public function getEstadoColorAttribute()
    {
        return [
            'nuevo' => 'blue-400',
            'impreso' => 'red-400',
            'operado' => 'gray-400',
            'conciliar' => 'yellow-400',
            'concluido' => 'green-400',
        ][$this->estado] ?? 'gray-400';
    }

    public function predio(){
        return $this->belongsTo(Predio::class, 'predio_id');
    }

    public function imagenes(){
        return $this->morphMany(File::class, 'fileable');
    }

    public function bloques(){
        return $this->hasMany(Bloque::class);
    }

    public function firmaElectronicas(){
        return $this->hasMany(FirmaElectronica::class);
    }

    public function firmaElectronica(){
        return $this->hasOne(FirmaElectronica::class)->where('estado', 'activo');
    }

    public function requerimientos(){
        return $this->morphMany(Requerimiento::class, 'requerimientoable');
    }

    public function caratula(){
        return $this->imagenes()->where('descripcion', 'avaluo')->orderBy('created_at', 'desc')->first()->url;
    }

    public function pdf(){
        return $this->morphOne(File::class, 'fileable')->where('descripcion', 'pdf');
    }

    public function fachada(){
        return $this->morphOne(File::class, 'fileable')->select('id', 'descripcion', 'fileable_id', 'fileable_type', 'url')->where('descripcion', 'fachada');
    }

    public function fachadaUrl(){

        return $this->fachada
            ? $this->fachada->getLink()
            : Storage::disk('public')->url('img/escudo_guinda.png');

    }

    public function foto2(){
        return $this->morphOne(File::class, 'fileable')
                        ->select('id', 'descripcion', 'fileable_id', 'fileable_type', 'url')
                        ->where('descripcion', 'foto2');
    }

    public function foto2Url(){

        return $this->foto2
            ? $this->foto2->getLink()
            : Storage::disk('public')->url('img/logo.png');

    }

    public function foto3(){
        return $this->morphOne(File::class, 'fileable')
                        ->select('id', 'descripcion', 'fileable_id', 'fileable_type', 'url')
                        ->where('descripcion', 'foto3');
    }

    public function foto3Url(){

        return $this->foto3
            ? $this->foto3->getLink()
            : Storage::disk('public')->url('img/logo.png');

    }

    public function foto4(){
        return $this->morphOne(File::class, 'fileable')
                        ->select('id', 'descripcion', 'fileable_id', 'fileable_type', 'url')
                        ->where('descripcion', 'foto4');
    }

    public function foto4Url(){

        return $this->foto4
            ? $this->foto4->getLink()
            : Storage::disk('public')->url('img/logo.png');

    }

    public function macrolocalizacion(){
        return $this->morphOne(File::class, 'fileable')
                        ->select('id', 'descripcion', 'fileable_id', 'fileable_type', 'url')
                        ->where('descripcion', 'macrolocalizacion');
    }

    public function macrolocalizacionUrl(){

        return $this->macrolocalizacion
                ? $this->macrolocalizacion->getLink()
                : Storage::disk('public')->url('img/logo.png');

    }

    public function microlocalizacion(){
        return $this->morphOne(File::class, 'fileable')
                        ->select('id', 'descripcion', 'fileable_id', 'fileable_type', 'url')
                        ->where('descripcion', 'microlocalizacion');
    }

    public function microlocalizacionUrl(){

        $microlocalizacion = $this->imagenes()->where('descripcion', 'microlocalizacion')->first();

        return $microlocalizacion
                ? $microlocalizacion->getLink()
                : Storage::disk('public')->url('img/logo.png');

    }

    public function poligonoImagen(){
        return $this->morphOne(File::class, 'fileable')
                        ->select('id', 'descripcion', 'fileable_id', 'fileable_type', 'url')
                        ->where('descripcion', 'poligonoImagen');
    }

    public function poligonoImagenUrl(){

        $poligonoImagen = $this->imagenes()->where('descripcion', 'poligonoImagen')->first();

        return $poligonoImagen
            ? $poligonoImagen->getLink()
            : Storage::disk('public')->url('img/logo.png');

    }

    public function poligonoDwg(){
        return $this->morphOne(File::class, 'fileable')
                        ->select('id', 'descripcion', 'fileable_id', 'fileable_type', 'url')
                        ->where('descripcion', 'poligonoDwg');
    }

    public function poligonoDwgUrl(){

        $poligonoDwg = $this->imagenes()->where('descripcion', 'poligonoDwg')->first();

        return $poligonoDwg?->getLink();

    }

    public function anexo(){
        return $this->morphOne(File::class, 'fileable')
                        ->select('id', 'descripcion', 'fileable_id', 'fileable_type', 'url')
                        ->where('descripcion', 'anexo');
    }

    public function anexoUrl(){

        $anexo = $this->imagenes()->where('descripcion', 'anexo')->first();

        return $anexo?->getLink();

    }

    public function revisiones(){
        return $this->hasMany(Revision::class);
    }

    public function folioAvaluo(){
        return $this->año . '-' . $this->folio . '-' . $this->usuario;
    }

}
