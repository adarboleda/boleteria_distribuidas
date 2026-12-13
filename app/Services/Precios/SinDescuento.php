<?php

namespace App\Services\Precios;

// Precio general: el cliente paga el precio de sus asientos más IVA.
class SinDescuento implements EstrategiaPrecio
{
    public function descuento(float $subtotal, int $cantidadAsientos): float
    {
        return 0.0;
    }

    public function nombre(): string
    {
        return 'general';
    }
}
