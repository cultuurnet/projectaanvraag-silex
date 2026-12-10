<?php

namespace App\LegacyWidget;

/**
 * Port of the Doctrine ODM 1.1 UuidGenerator that Silex used for the "_id" and "id" of widget pages:
 * a random v4 uuid, hashed into a v5-style uuid with the host name, without dashes.
 */
final class UuidGenerator
{
    public function generate(): string
    {
        $namespace = sprintf(
            '%04x%04x%04x%04x%04x%04x%04x%04x',
            mt_rand(0, 0xffff),
            mt_rand(0, 0xffff),
            mt_rand(0, 0xffff),
            mt_rand(0, 0x0fff) | 0x4000,
            mt_rand(0, 0x3fff) | 0x8000,
            mt_rand(0, 0xffff),
            mt_rand(0, 0xffff),
            mt_rand(0, 0xffff)
        );

        $hash = sha1((string) hex2bin($namespace) . php_uname('n'));

        return sprintf(
            '%08s%04s%04x%04x%12s',
            substr($hash, 0, 8),
            substr($hash, 8, 4),
            (hexdec((string) substr($hash, 12, 4)) & 0x0fff) | 0x3000,
            (hexdec((string) substr($hash, 16, 4)) & 0x3fff) | 0x8000,
            substr($hash, 20, 12)
        );
    }
}
