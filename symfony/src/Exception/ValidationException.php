<?php

namespace App\Exception;

use RuntimeException;

/**
 * Port of the Silex CultuurNet\ProjectAanvraag\Core\Exception\ValidationException:
 * answered with a 400 and {"code": ..., "message": ...} for requests that accept JSON.
 */
abstract class ValidationException extends RuntimeException
{
    abstract public function getValidationCode(): string;
}
