<?php

namespace App\Exceptions;

class EventoConVentasException extends NegocioException
{
    protected string $codigo = 'EVENTO_CON_VENTAS';
}
