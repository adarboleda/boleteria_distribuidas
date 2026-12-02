<?php

namespace App\Exceptions;

class AsientoNoDisponibleException extends NegocioException
{
    protected string $codigo = 'ASIENTO_NO_DISPONIBLE';
}
