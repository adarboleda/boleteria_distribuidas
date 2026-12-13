<?php

namespace App\Services\Precios;

// Estrategia de precio (patrón Strategy). Cada regla de descuento es una clase distinta.
// CompraService recibe la estrategia por inyección: cambiarla no obliga a tocar el servicio.
interface EstrategiaPrecio
{
    // Monto que se descuenta del subtotal del pedido.
    public function descuento(float $subtotal, int $cantidadAsientos): float;

    // Nombre de la estrategia, para el log.
    public function nombre(): string;
}
