
<?php

namespace App\Exceptions;

use RuntimeException;

class InvalidReservationStateException extends RuntimeException
{
    public function __construct(string $status)
    {
        parent::__construct(
            "Reservation cannot be processed in its current state: {$status}."
        );
    }
}
