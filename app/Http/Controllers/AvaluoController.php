<?php

namespace App\Http\Controllers;

use Barryvdh\DomPDF\Facade\Pdf;

class AvaluoController extends Controller
{

    public function avaluo($predio){

        $predio->load('propietarios.persona');

        $datos_control = (object)[];

        $datos_control->solicitante = $predio->avaluo->solicitante;
        $datos_control->impreso_por = auth()->user()->name;
        $datos_control->impreso_en = now()->format('d/m/Y H:i:s');

        $predio->avaluo->load('fachada', 'foto2', 'foto3', 'foto4',
                            'macrolocalizacion', 'microlocalizacion',
                            'poligonoImagen', 'poligonoDwg', 'anexo'
                        );

        $pdf = Pdf::loadView('avaluos.avaluo', [
            'datos_control' => $datos_control,
            'predio' => $predio,
            'fachada' => $predio->avaluo->fachadaUrl(),
            'foto2' => $predio->avaluo->foto2Url(),
            'foto3' => $predio->avaluo->foto3Url(),
            'foto4' => $predio->avaluo->foto4Url(),
            'macrolocalizacion' => $predio->avaluo->macrolocalizacionUrl(),
            'microlocalizacion' => $predio->avaluo->microlocalizacionUrl(),
            'poligonoImagen' => $predio->avaluo->poligonoImagenUrl(),
        ]);

        $pdf->render();

        $dom_pdf = $pdf->getDomPDF();

        $canvas = $dom_pdf->get_canvas();

        $canvas->page_text(480, 960, "Página: {PAGE_NUM} de {PAGE_COUNT}", null, 10, array(1, 1, 1));

        $canvas->page_text(35, 960, 'Avalúo - ' . $predio->avaluo->año .'-' . $predio->avaluo->folio .'-' . $predio->avaluo->usuario, null, 9, array(1, 1, 1));

        return $pdf;

    }

}
