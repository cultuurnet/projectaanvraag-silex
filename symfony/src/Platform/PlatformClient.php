<?php

namespace App\Platform;

use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Port of the token lookup in the Silex CultuurNet\ProjectAanvraag\Platform\PlatformClient.
 */
final class PlatformClient implements PlatformClientInterface
{
    private HttpClientInterface $platformClient;

    public function __construct(HttpClientInterface $platformClient)
    {
        $this->platformClient = $platformClient;
    }

    public function isValidToken(string $idToken): bool
    {
        try {
            return $this->platformClient->request('GET', '/api/token/' . $idToken)->getStatusCode() === 200;
        } catch (ExceptionInterface $e) {
            return false;
        }
    }

    public function getUserForToken(string $idToken): ?array
    {
        try {
            $response = $this->platformClient->request('GET', '/api/token/' . $idToken);
            if ($response->getStatusCode() !== 200) {
                return null;
            }

            $user = json_decode($response->getContent(), true);
        } catch (ExceptionInterface $e) {
            return null;
        }

        return is_array($user) && $user !== [] ? $user : null;
    }

    public function hasAccessOnIntegration(string $idToken, string $integrationId): bool
    {
        try {
            $response = $this->platformClient->request(
                'GET',
                '/api/token/' . $idToken . '/integration/' . $integrationId
            );

            return $response->getStatusCode() === 200;
        } catch (ExceptionInterface $e) {
            return false;
        }
    }
}
