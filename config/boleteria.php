<?php

return [
    // Segundos que un asiento queda reservado mientras se paga.
    'hold_segundos' => (int) env('HOLD_SEGUNDOS', 300),

    // Máximo de asientos que una persona puede tener por evento.
    'max_asientos_por_persona' => 6,

    // IVA aplicado al subtotal del pedido.
    'iva' => 0.15,

    // Dirección pública del servidor de tiempo real (Reverb) que usa el navegador.
    // Vacía = la misma máquina que sirve la página, puerto 8080, sin TLS (uso local).
    // Con un túnel público: host del túnel de Reverb, puerto 443 y esquema https.
    'reverb_publico' => [
        'host' => env('REVERB_PUBLIC_HOST', ''),
        'port' => (int) env('REVERB_PUBLIC_PORT', 8080),
        'tls' => env('REVERB_PUBLIC_SCHEME', 'http') === 'https',
    ],
];
