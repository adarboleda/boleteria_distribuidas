<?php

namespace App\Support;

// Calcula las formas del mapa general (SVG) a partir de la configuración.
// El estadio usa sectores de anillo elíptico; el teatro usa rectángulos.
class GeometriaMapa
{
    // Centro del óvalo dentro del lienzo de 1000 x 700.
    public const CX = 500;
    public const CY = 350;

    // Punto sobre una elipse. El ángulo va en grados, con 0 a la derecha y 90 abajo.
    private static function punto(float $rx, float $ry, float $grados): array
    {
        $rad = deg2rad($grados);

        return [self::CX + $rx * cos($rad), self::CY + $ry * sin($rad)];
    }

    // Sector de anillo entre dos elipses (exterior e interior) y dos ángulos.
    // anillo = [ax, ay, bx, by]: ax, ay es el borde exterior y bx, by el interior.
    public static function sector(array $anillo, float $desde, float $hasta): string
    {
        [$ax, $ay, $bx, $by] = $anillo;

        [$x1, $y1] = self::punto($ax, $ay, $desde);
        [$x2, $y2] = self::punto($ax, $ay, $hasta);
        [$x3, $y3] = self::punto($bx, $by, $hasta);
        [$x4, $y4] = self::punto($bx, $by, $desde);

        $grande = ($hasta - $desde) > 180 ? 1 : 0;

        return sprintf(
            'M%.1f %.1f A%.1f %.1f 0 %d 1 %.1f %.1f L%.1f %.1f A%.1f %.1f 0 %d 0 %.1f %.1f Z',
            $x1, $y1, $ax, $ay, $grande, $x2, $y2,
            $x3, $y3, $bx, $by, $grande, $x4, $y4,
        );
    }

    // Punto donde se coloca el nombre del bloque, en medio del sector.
    public static function centro(array $anillo, float $desde, float $hasta): array
    {
        [$ax, $ay, $bx, $by] = $anillo;

        return self::punto(($ax + $bx) / 2, ($ay + $by) / 2, ($desde + $hasta) / 2);
    }

    public static function rectangulo(float $x, float $y, float $w, float $h): string
    {
        return sprintf('M%.1f %.1f h%.1f v%.1f h%.1f Z', $x, $y, $w, $h, -$w);
    }
}
