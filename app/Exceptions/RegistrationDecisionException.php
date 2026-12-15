<?php

namespace App\Exceptions;

use App\Support\ErrorHandler;
use RuntimeException;

/** Conflit métier d’une décision d’inscription, distinct des erreurs SQL. */
class RegistrationDecisionException extends RuntimeException
{
    /** Transporte un code public stable et le statut HTTP adapté. */
    public function __construct(public readonly string $errorCode, public readonly int $httpStatus = 409)
    {
        parent::__construct(ErrorHandler::message($errorCode));
    }
}
