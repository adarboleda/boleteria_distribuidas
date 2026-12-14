<?php

namespace App\Http\Controllers;

use App\Models\Evento;
use App\Support\GeometriaMapa;
use Illuminate\Support\Facades\Auth;

class EventoController extends Controller
{
    // Mapa de asientos de un evento. Solo se abre si el evento está activo.
    public function mapa(Evento $evento)
    {
        abort_unless($evento->publicado && $evento->termina_en->isFuture(), 404);

        $userId = Auth::id();

        $asientos = $evento->asientos()->get()->map(fn ($a) => [
            'id' => $a->id,
            'localidad' => $a->localidad,
            'localidad_nombre' => $evento->datosLocalidad($a->localidad)['nombre'],
            'bloque' => $a->bloque,
            'fila' => $a->fila,
            'numero' => $a->numero,
            'codigo' => $a->codigo(),
            'precio' => (float) $a->precio,
            'estado' => $a->estado === 'reservado' && $a->hold_hasta?->isPast() ? 'libre' : $a->estado,
            'mio' => $userId !== null && $a->user_id === $userId && $a->estado === 'reservado',
        ]);

        $recinto = $evento->configRecinto();

        return view('eventos.mapa', [
            'evento' => $evento,
            'recinto' => $recinto,
            'zonas' => $this->zonas($evento, $recinto),
            'asientos' => $asientos,
            'max' => config('boleteria.max_asientos_por_persona'),
            'iva' => config('boleteria.iva'),
        ]);
    }

    // Forma de cada bloque para el mapa general: sector de anillo (estadio) o rectángulo (teatro).
    private function zonas(Evento $evento, array $recinto): array
    {
        $zonas = [];

        foreach ($recinto['localidades'] as $localidad => $datos) {
            $propios = $evento->datosLocalidad($localidad);

            foreach ($datos['bloques'] as $bloque => $m) {
                if (isset($m['desde'])) {
                    $anillo = $datos['anillo'];
                    [$lx, $ly] = GeometriaMapa::centro($anillo, $m['desde'], $m['hasta']);
                    $d = GeometriaMapa::sector($anillo, $m['desde'], $m['hasta']);
                } else {
                    $lx = $m['x'] + $m['w'] / 2;
                    $ly = $m['y'] + $m['h'] / 2;
                    $d = GeometriaMapa::rectangulo($m['x'], $m['y'], $m['w'], $m['h']);
                }

                $zonas[] = [
                    'localidad' => $localidad,
                    'nombre' => $propios['nombre'],
                    'bloque' => $bloque,
                    'etiqueta' => $m['etiqueta'] ?? $bloque,
                    'precio' => number_format($propios['precio'], 2),
                    'color' => $datos['color'],
                    'd' => $d,
                    'lx' => round($lx, 1),
                    'ly' => round($ly, 1),
                    'pequena' => isset($m['desde']) ? ($m['hasta'] - $m['desde']) < 8 : $m['w'] < 100,
                ];
            }
        }

        // Gradería decorativa (no se reserva).
        $gradas = [];
        foreach ($recinto['gradas'] ?? [] as $grada) {
            [$lx, $ly] = GeometriaMapa::centro($grada['anillo'], $grada['desde'], $grada['hasta']);
            $gradas[] = [
                'd' => GeometriaMapa::sector($grada['anillo'], $grada['desde'], $grada['hasta']),
                'lx' => round($lx, 1),
                'ly' => round($ly, 1),
                'etiqueta' => $grada['etiqueta'],
            ];
        }

        return ['zonas' => $zonas, 'gradas' => $gradas];
    }
}
