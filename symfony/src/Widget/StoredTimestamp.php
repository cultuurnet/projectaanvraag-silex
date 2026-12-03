<?php

namespace App\Widget;

/**
 * A BSON timestamp of a widget page ("created", "last_updated").
 *
 * Silex outputs only the seconds. The increment is kept so a timestamp is written back unchanged.
 */
final class StoredTimestamp
{
    private int $seconds;

    private int $increment;

    public function __construct(int $seconds, int $increment)
    {
        $this->seconds = $seconds;
        $this->increment = $increment;
    }

    public function getSeconds(): int
    {
        return $this->seconds;
    }

    public function getIncrement(): int
    {
        return $this->increment;
    }

    public function __toString(): string
    {
        return (string) $this->seconds;
    }
}
