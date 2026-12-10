<?php

namespace App\Cors;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Port of JDesrosiers\Silex\Provider\Cors with the settings of the Silex app:
 * the configured origins, credentials allowed and the Authorization header exposed.
 * Allowed methods come from the Allow header of the preflight response, any request header is allowed.
 */
final class Cors
{
    private const EXPOSE_HEADERS = 'Authorization';

    /**
     * @var string[]
     */
    private array $allowedOrigins;

    /**
     * @param string[] $allowedOrigins Origins from config.yml (cors.origins). A "*" subdomain is a wildcard.
     */
    public function __construct(array $allowedOrigins)
    {
        $this->allowedOrigins = $allowedOrigins;
    }

    public function addHeaders(Request $request, Response $response): void
    {
        $origin = $request->headers->get('Origin');
        if ($origin === null) {
            return;
        }

        $headers = [];
        if ($request->getMethod() === 'OPTIONS' && $request->headers->has('Access-Control-Request-Method')) {
            $requestMethod = (string) $request->headers->get('Access-Control-Request-Method');
            $allowedMethods = preg_split('/\s*,\s*/', (string) $response->headers->get('Allow')) ?: [];
            if (!in_array($requestMethod, array_filter($allowedMethods), true)) {
                return;
            }

            $headers['Access-Control-Allow-Headers'] = $request->headers->get('Access-Control-Request-Headers');
            $headers['Access-Control-Allow-Methods'] = $requestMethod;
        } else {
            $headers['Access-Control-Expose-Headers'] = self::EXPOSE_HEADERS;
        }

        if (!$this->isOriginAllowed($origin)) {
            return;
        }

        $headers['Access-Control-Allow-Origin'] = $origin;
        $headers['Access-Control-Allow-Credentials'] = 'true';

        $response->headers->add(array_filter($headers));
    }

    private function isOriginAllowed(string $origin): bool
    {
        foreach ($this->allowedOrigins as $allowedOrigin) {
            if (preg_match($this->originToRegex((string) $allowedOrigin), $origin) === 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * "https://*.example.com" matches any single subdomain level, like in the Silex provider.
     */
    private function originToRegex(string $origin): string
    {
        $quoted = preg_quote($origin, '/');

        return '/^' . preg_replace('/(?<=^|\/)\\\\\*(?=\\\\\.)/', '[^.]+', $quoted) . '$/';
    }
}
