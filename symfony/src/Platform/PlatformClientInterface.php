<?php

namespace App\Platform;

interface PlatformClientInterface
{
    /**
     * Returns the claims of the user the id token belongs to, or null when the token isn't valid.
     *
     * @return array<string, mixed>|null
     */
    public function getUserForToken(string $idToken): ?array;

    /**
     * Whether publiq-platform accepts the id token: it answers 200, like the check of Silex.
     */
    public function isValidToken(string $idToken): bool;

    /**
     * Whether the user of the id token may manage the integration on publiq-platform.
     */
    public function hasAccessOnIntegration(string $idToken, string $integrationId): bool;
}
