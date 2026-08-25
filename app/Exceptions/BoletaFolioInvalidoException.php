<?php

namespace App\Exceptions;

use RuntimeException;

class BoletaFolioInvalidoException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('El folio de boleta no es válido.');
    }
}
