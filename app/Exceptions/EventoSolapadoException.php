<?php

namespace App\Exceptions;

class EventoSolapadoException extends NegocioException
{
    protected string $codigo = 'EVENTO_SOLAPADO';
}
