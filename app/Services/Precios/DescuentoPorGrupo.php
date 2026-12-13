<?php

namespace App\Services\Precios;

// Descuento por grupo: si la compra tiene al menos "minimo" asientos, se descuenta un porcentaje del subtotal.
class DescuentoPorGrupo implements EstrategiaPrecio
{
    public function __construct(private int $minimo, private float $porcentaje)
    {
    }

    public function descuento(float $subtotal, int $cantidadAsientos): float
    {
        if ($cantidadAsientos < $this->minimo) {
            return 0.0;
        }

        return round($subtotal * $this->porcentaje, 2);
    }

    public function nombre(): string
    {
        return 'grupo';
    }
}
