<?php

namespace App\Exceptions;

use RuntimeException;

class BoletaFolioRequeridoException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Para consultar esta boleta, ingresa el folio de boleta.');
    }
}
