<?php

namespace App\Exceptions;

class LimiteAsientosException extends NegocioException
{
    protected string $codigo = 'LIMITE_ASIENTOS';
}
