<?php

namespace App\Exceptions;

use RuntimeException;

class VehicleNotParkedException extends RuntimeException
{
    public function __construct(string $plate)
    {
        parent::__construct("No active parking session found for vehicle '{$plate}'.");
    }
}
