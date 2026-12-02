<?php

// Distribución de los dos escenarios. Cada localidad tiene un precio, un color y bloques.
//
// Estadio: el mapa es un óvalo. Cada localidad tiene un 'anillo' [ax, ay, bx, by] (elipse
// exterior y elipse interior) y cada bloque tiene un arco en grados ('desde', 'hasta').
// Los grados van con 0 a la derecha y 90 abajo, como en pantalla.
//
// Teatro: el mapa es rectangular. Cada bloque tiene su posición (x, y, w, h) en un lienzo
// de 1000 x 700.
//
// Los asientos se generan a partir de 'filas' y 'asientos' cuando se crea un evento.

return [

    'estadio_atahualpa' => [
        'nombre' => 'Estadio Olímpico Atahualpa',
        'ciudad' => 'Quito',
        'tipo' => 'estadio',
        'escenario' => ['x' => 390, 'y' => 150, 'w' => 220, 'h' => 46],
        // Gradería general: decorativa, no se reserva. Los sectores son simétricos respecto a 270° (arriba).
        'gradas_texto' => 'GRADERÍA GENERAL',
        'gradas' => [
            ['anillo' => [470, 320, 330, 215], 'desde' => 236, 'hasta' => 252, 'etiqueta' => ''],
            ['anillo' => [470, 320, 330, 215], 'desde' => 252, 'hasta' => 270, 'etiqueta' => ''],
            ['anillo' => [470, 320, 330, 215], 'desde' => 270, 'hasta' => 288, 'etiqueta' => ''],
            ['anillo' => [470, 320, 330, 215], 'desde' => 288, 'hasta' => 304, 'etiqueta' => ''],
        ],

        // Bloques del campo. Se dejan vacíos: lo que se ve en el campo no es seleccionable,
        // así que no se dibuja. Para agregar bloques con asientos, va en 'localidades'.
        // Elementos decorativos del campo (no se venden): FOH y DELAY.
        'campo' => [
            ['x' => 346, 'y' => 420, 'w' => 34, 'h' => 46, 'color' => '#4a4852', 'texto' => 'FOH'],
            ['x' => 620, 'y' => 420, 'w' => 34, 'h' => 46, 'color' => '#4a4852', 'texto' => 'DELAY'],
        ],
        'localidades' => [
            'TRIBUNA' => [
                'precio' => 35.00,
                'color' => '#2f3bd6',
                'anillo' => [470, 320, 330, 215],
                'bloques' => [
                    'A' => ['desde' => 140.00, 'hasta' => 151.25, 'filas' => 3, 'asientos' => 8],
                    'B' => ['desde' => 151.25, 'hasta' => 162.50, 'filas' => 3, 'asientos' => 8],
                    'C' => ['desde' => 162.50, 'hasta' => 173.75, 'filas' => 3, 'asientos' => 8],
                    'D' => ['desde' => 173.75, 'hasta' => 185.00, 'filas' => 3, 'asientos' => 8],
                    'E' => ['desde' => 185.00, 'hasta' => 196.25, 'filas' => 3, 'asientos' => 8],
                    'F' => ['desde' => 196.25, 'hasta' => 207.50, 'filas' => 3, 'asientos' => 8],
                    'G' => ['desde' => 207.50, 'hasta' => 218.75, 'filas' => 3, 'asientos' => 8],
                    'H' => ['desde' => 218.75, 'hasta' => 230.00, 'filas' => 3, 'asientos' => 8],
                ],
            ],
            'PREFERENCIA' => [
                'precio' => 60.00,
                'color' => '#1f6bff',
                'anillo' => [470, 320, 330, 215],
                'bloques' => [
                    // Abarca -50° a 40°: es el espejo exacto de TRIBUNA (140° a 230°).
                    'A' => ['desde' => -50.00, 'hasta' => -27.50, 'filas' => 4, 'asientos' => 10],
                    'B' => ['desde' => -27.50, 'hasta' => -5.00, 'filas' => 4, 'asientos' => 10],
                    'C' => ['desde' => -5.00, 'hasta' => 17.50, 'filas' => 4, 'asientos' => 10],
                    'D' => ['desde' => 17.50, 'hasta' => 40.00, 'filas' => 4, 'asientos' => 10],
                ],
            ],
            'PALCO' => [
                'precio' => 103.50,
                'color' => '#7cb8f4',
                'anillo' => [330, 215, 285, 180],
                'bloques' => [
                    'A' => ['desde' => 163.00, 'hasta' => 169.80, 'filas' => 2, 'asientos' => 4],
                    'B' => ['desde' => 169.80, 'hasta' => 176.60, 'filas' => 2, 'asientos' => 4],
                    'C' => ['desde' => 176.60, 'hasta' => 183.40, 'filas' => 2, 'asientos' => 4],
                    'D' => ['desde' => 183.40, 'hasta' => 190.20, 'filas' => 2, 'asientos' => 4],
                    'E' => ['desde' => 190.20, 'hasta' => 197.00, 'filas' => 1, 'asientos' => 4],
                ],
            ],
            'PLATEA ALTA' => [
                'precio' => 25.00,
                'color' => '#7a2ff0',
                'anillo' => [470, 320, 330, 215],
                'bloques' => [
                    'A' => ['desde' => 40.00, 'hasta' => 65.00, 'filas' => 3, 'asientos' => 10],
                    'B' => ['desde' => 65.00, 'hasta' => 90.00, 'filas' => 3, 'asientos' => 10],
                    'C' => ['desde' => 90.00, 'hasta' => 115.00, 'filas' => 3, 'asientos' => 10],
                    'D' => ['desde' => 115.00, 'hasta' => 140.00, 'filas' => 3, 'asientos' => 10],
                ],
            ],
            // Zona central del campo (antes decorativa). Precio de $40.00: suposición de ejemplo, cámbialo aquí.
            'CENTRAL' => [
                'precio' => 40.00,
                'color' => '#c95b8e',
                'bloques' => [
                    'D1' => ['x' => 290, 'y' => 250, 'w' => 40, 'h' => 80, 'filas' => 2, 'asientos' => 2],
                    'A1' => ['x' => 334, 'y' => 250, 'w' => 108, 'h' => 80, 'filas' => 2, 'asientos' => 6],
                    'A2' => ['x' => 446, 'y' => 250, 'w' => 108, 'h' => 80, 'filas' => 2, 'asientos' => 6],
                    'A3' => ['x' => 558, 'y' => 250, 'w' => 108, 'h' => 80, 'filas' => 2, 'asientos' => 6],
                    'D2' => ['x' => 670, 'y' => 250, 'w' => 40, 'h' => 80, 'filas' => 2, 'asientos' => 2],
                    'E1' => ['x' => 290, 'y' => 334, 'w' => 40, 'h' => 80, 'filas' => 2, 'asientos' => 2],
                    'B1' => ['x' => 334, 'y' => 334, 'w' => 108, 'h' => 80, 'filas' => 2, 'asientos' => 6],
                    'B2' => ['x' => 446, 'y' => 334, 'w' => 108, 'h' => 80, 'filas' => 2, 'asientos' => 6],
                    'B3' => ['x' => 558, 'y' => 334, 'w' => 108, 'h' => 80, 'filas' => 2, 'asientos' => 6],
                    'E2' => ['x' => 670, 'y' => 334, 'w' => 40, 'h' => 80, 'filas' => 2, 'asientos' => 2],
                    'F1' => ['x' => 386, 'y' => 420, 'w' => 60, 'h' => 46, 'filas' => 1, 'asientos' => 4],
                    'C' => ['x' => 450, 'y' => 420, 'w' => 100, 'h' => 46, 'filas' => 1, 'asientos' => 8],
                    'F2' => ['x' => 554, 'y' => 420, 'w' => 60, 'h' => 46, 'filas' => 1, 'asientos' => 4],
                ],
            ],
        ],
    ],

    'teatro_bolivar' => [
        'nombre' => 'Teatro Bolívar',
        'ciudad' => 'Quito',
        'tipo' => 'teatro',
        'escenario' => ['x' => 300, 'y' => 18, 'w' => 400, 'h' => 60],
        'cancha' => null,
        'gradas' => [],
        'localidades' => [
            'PALCOS' => [
                'precio' => 22.00,
                'color' => '#6c5ce7',
                'bloques' => [
                    'IZQUIERDO' => ['x' => 50, 'y' => 110, 'w' => 130, 'h' => 260, 'filas' => 1, 'asientos' => 6],
                    'DERECHO' => ['x' => 820, 'y' => 110, 'w' => 130, 'h' => 260, 'filas' => 1, 'asientos' => 6],
                ],
            ],
            'PLATEA' => [
                'precio' => 30.00,
                'color' => '#3b1f7a',
                'bloques' => [
                    'CENTRAL' => ['x' => 220, 'y' => 110, 'w' => 560, 'h' => 260, 'filas' => 6, 'asientos' => 10],
                ],
            ],
            'GALERIA' => [
                'precio' => 15.00,
                'color' => '#b9a8ea',
                'bloques' => [
                    'CENTRAL' => ['x' => 220, 'y' => 390, 'w' => 560, 'h' => 170, 'filas' => 3, 'asientos' => 12],
                ],
            ],
        ],
    ],
];
