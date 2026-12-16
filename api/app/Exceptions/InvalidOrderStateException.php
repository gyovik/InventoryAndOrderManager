<?php

namespace App\Exceptions;

use DomainException;

class InvalidOrderStateException extends DomainException
{
    protected $message = 'A rendelés státusza nem megfelelő a kért módosítás végrehajtásához';

    public function render()
    {
        // The HTTP 409 Conflict: indicates a request conflict with the current state of the target resource.
        return response()->json(["message" => $this->getMessage()], 409); 
    }
}
