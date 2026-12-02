<?php

namespace App\Exceptions;

class CompraNoCancelableException extends NegocioException
{
    protected string $codigo = 'COMPRA_NO_CANCELABLE';
}
