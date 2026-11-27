<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Thrown when an action would leave the site without any administrator.
 * Rendered as a 403 with this message.
 */
class LastAdminException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('No se puede eliminar ni quitar el rol al último administrador.');
    }

    public function render()
    {
        abort(403, $this->getMessage());
    }
}
