<?php

namespace App\Exceptions;

use RuntimeException;

class VehicleAlreadyParkedException extends RuntimeException
{
    public function __construct(string $plate)
    {
        parent::__construct("Vehicle '{$plate}' is already parked in this lot.");
    }
}
