<?php

return [
    // Segundos que un asiento queda reservado mientras se paga.
    'hold_segundos' => (int) env('HOLD_SEGUNDOS', 300),

    // Máximo de asientos que una persona puede tener por evento.
    'max_asientos_por_persona' => 6,

    // IVA aplicado al subtotal del pedido.
    'iva' => 0.15,
];
