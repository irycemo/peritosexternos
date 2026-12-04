<?php

namespace App\Http\Controllers;

use Imagick;
use App\Models\File;
use App\Models\Avaluo;
use Illuminate\Support\Str;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Models\FirmaElectronica;
use App\Traits\GeneradorQRTrait;
use App\Traits\AvaluoCadenaTrait;
use PhpCfdi\Credentials\Credential;
use Illuminate\Support\Facades\Storage;

class FirmaElectronicaController extends Controller
{

    use AvaluoCadenaTrait;
    use GeneradorQRTrait;

    public function firmarElectronicamente(Avaluo $avaluo, string $cer, string $key, string $password){

        $this->resetCaratula($avaluo);

        $fiel = Credential::openFiles(
            $cer,
            $key,
            $password
        );

        $object = (object)[];

        $datos_control = (object)[];

        $datos_control->impreso_en = now()->format('d/m/Y H:i:s');
        $datos_control->valuador = $avaluo->creadoPor->name;

        $object->datos_control = $datos_control;
        $object->avaluo = $this->crearCadena($avaluo);

        $firma = $fiel->sign(json_encode($object));

        $firma_electronica = FirmaElectronica::create([
            'estado' => 'activo',
            'cadena_original' => json_encode($object),
            'cadena_encriptada' => base64_encode($firma),
            'avaluo_id' => $avaluo->id,
        ]);

        $qr = $this->generadorQr($firma_electronica->uuid);

        $pdf = null;

        $avaluo->load('fachada', 'foto2', 'foto3', 'foto4',
                            'macrolocalizacion', 'microlocalizacion',
                            'poligonoImagen', 'poligonoDwg', 'anexo'
                        );

        $pdf = Pdf::loadView('avaluos.avaluo', [
            'datos_control' => $datos_control,
            'avaluo' => $object->avaluo,
            'predio' => $avaluo->predio,
            'qr' => $qr,
            'firma_electronica' => $firma_electronica,
            'fachada' => $avaluo->fachadaUrl(),
            'foto2' => $avaluo->foto2Url(),
            'foto3' => $avaluo->foto3Url(),
            'foto4' => $avaluo->foto4Url(),
            'macrolocalizacion' => $avaluo->macrolocalizacionUrl(),
            'microlocalizacion' => $avaluo->microlocalizacionUrl(),
            'poligonoImagen' => $avaluo->poligonoImagenUrl(),
        ]);

        $pdf->render();

        $dom_pdf = $pdf->getDomPDF();

        $canvas = $dom_pdf->get_canvas();

        $canvas->page_text(480, 960, "Página: {PAGE_NUM} de {PAGE_COUNT}", null, 10, array(1, 1, 1));

        $canvas->page_text(35, 960, 'Avalúo - ' . $avaluo->año .'-' . $avaluo->folio .'-' . $avaluo->usuario, null, 9, array(1, 1, 1));

        $this->crearImagenConMarcaDeAgua($firma_electronica);

        return $pdf;

    }

    public function reimprimirAvaluo(FirmaElectronica $firma_electronica){

        $object = json_decode($firma_electronica->cadena_original);

        $qr = $this->generadorQr($firma_electronica->uuid);

        $firma_electronica->avaluo->load('fachada', 'foto2', 'foto3', 'foto4',
                            'macrolocalizacion', 'microlocalizacion',
                            'poligonoImagen', 'poligonoDwg', 'anexo'
                        );

        $pdf = Pdf::loadView('avaluos.avaluo', [
            'datos_control' => $object->datos_control,
            'qr' => $qr,
            'predio' => $firma_electronica->avaluo->predio,
            'avaluo' => $object->avaluo,
            'firma_electronica' => $firma_electronica,
            'fachada' => $firma_electronica->avaluo->fachadaUrl(),
            'foto2' => $firma_electronica->avaluo->foto2Url(),
            'foto3' => $firma_electronica->avaluo->foto3Url(),
            'foto4' => $firma_electronica->avaluo->foto4Url(),
            'macrolocalizacion' => $firma_electronica->avaluo->macrolocalizacionUrl(),
            'microlocalizacion' => $firma_electronica->avaluo->microlocalizacionUrl(),
            'poligonoImagen' => $firma_electronica->avaluo->poligonoImagenUrl(),
        ]);

        $pdf->render();

        $dom_pdf = $pdf->getDomPDF();

        $canvas = $dom_pdf->get_canvas();

        $canvas->page_text(480, 960, "Página: {PAGE_NUM} de {PAGE_COUNT}", null, 10, array(1, 1, 1));

        $canvas->page_text(35, 960, 'Avalúo' . '-' . $object->avaluo->año .'-' .$object->avaluo->folio . '-' . $object->avaluo->usuario, null, 9, array(1, 1, 1));

        return $pdf;

    }

    public function crearImagenConMarcaDeAgua(FirmaElectronica $firma_electronica){

        http_clear_last_response_headers();

        $object = json_decode($firma_electronica->cadena_original);

        $qr = $this->generadorQr($firma_electronica->uuid);

        $firma_electronica->avaluo->load('fachada', 'foto2', 'foto3', 'foto4',
                            'macrolocalizacion', 'microlocalizacion',
                            'poligonoImagen', 'poligonoDwg', 'anexo'
                        );

        $pdf = Pdf::loadView('avaluos.avaluo', [
            'datos_control' => $object->datos_control,
            'qr' => $qr,
            'predio' => $firma_electronica->avaluo->predio,
            'avaluo' => $object->avaluo,
            'firma_electronica' => $firma_electronica,
            'fachada' => $firma_electronica->avaluo->fachadaUrl(),
            'foto2' => $firma_electronica->avaluo->foto2Url(),
            'foto3' => $firma_electronica->avaluo->foto3Url(),
            'foto4' => $firma_electronica->avaluo->foto4Url(),
            'macrolocalizacion' => $firma_electronica->avaluo->macrolocalizacionUrl(),
            'microlocalizacion' => $firma_electronica->avaluo->microlocalizacionUrl(),
            'poligonoImagen' => $firma_electronica->avaluo->poligonoImagenUrl(),
        ]);

        $pdf->render();

        $dom_pdf = $pdf->getDomPDF();

        $canvas = $dom_pdf->get_canvas();

        $canvas->page_text(480, 960, "Página: {PAGE_NUM} de {PAGE_COUNT}", null, 10, array(1, 1, 1));

        $canvas->page_text(35, 960, $object->avaluo->año .'-' .$object->avaluo->folio . '-' . $object->avaluo->usuario, null, 9, array(1, 1, 1));

        $canvas->page_script(function ($pageNumber, $pageCount, $canvas, $fontMetrics) {
            $w = $canvas->get_width();
            $h = $canvas->get_height();

            $canvas->image(public_path('storage/img/watermark.png'), 0, 0, $w, $h, $resolution = "normal");

        });

        $nombre = Str::random(40);

        $nombreFinal = $nombre . '.pdf';

        Storage::disk('avaluos')->put($nombreFinal, $pdf->output());

        $pdfImagen = new \Spatie\PdfToImage\Pdf('/var/www/html/peritosexternos/storage/app/avaluos/' . $nombreFinal);

        $all = new Imagick();

        for ($i=1; $i <= $pdfImagen->pageCount(); $i++) {

            $nombre_img = $nombre . '_' . $i . '.jpg';

            $pdfImagen->selectPage($i)->save('/var/www/html/peritosexternos/storage/app/avaluos/'. $nombre_img);

            $im = new Imagick(Storage::disk('avaluos')->path($nombre_img));

            $all->addImage($im);

            unlink('/var/www/html/peritosexternos/storage/app/avaluos/' . $nombre_img);

        }

        $all->resetIterator();
        $combined = $all->appendImages(true);
        $combined->setImageFormat("jpg");

        if(app()->isProduction()){

            Storage::disk('s3')->put(config('services.ses.ruta_caratulas') . $nombre . '.jpg', $combined);

        }else{

            file_put_contents("/var/www/html/peritosexternos/storage/app/caratulas/" . $nombre . '.jpg', $combined);

        }

        File::create([
            'fileable_type' => 'App\Models\Avaluo',
            'fileable_id'=> $firma_electronica->avaluo->id,
            'descripcion' => 'avaluo',
            'url' => $nombre . '.jpg'
        ]);

        unlink('/var/www/html/peritosexternos/storage/app/avaluos/' . $nombreFinal);

    }

}
