<?php

namespace App\Exception;

final class MissingRequiredFieldsException extends ValidationException
{
    /**
     * @param string[] $fields
     */
    public static function forFields(array $fields): self
    {
        return new self('Some required fields are missing: ' . implode(', ', $fields));
    }

    public function getValidationCode(): string
    {
        return 'MISSING_REQUIRED_FIELDS';
    }
}
