<?php

namespace App\Strangler;

/**
 * Decides per request whether the Symfony app or the Silex app handles it.
 *
 * web/index.php requires this file before any autoloader is loaded, so it must stay
 * free of dependencies. Add a route here in the same PR that ports it to Symfony;
 * remove it again to roll back to the Silex implementation.
 */
final class SymfonyRoutes
{
    /**
     * HTTP method => path regexes handled by Symfony. HEAD requests use the GET list.
     */
    private const ROUTES = [
        'POST' => [
            // POST /project/{uuid}. The variant with a trailing slash stays on Silex.
            '#^/project/[^/]+$#',
        ],
        'GET' => [
            '#^/symfony/health$#',
            '#^/uitid/user$#',
            '#^/uitid/logout$#',
            // GET /project/{id}. "/project/{uuid}/widget/" stays on Silex (it has a slash after the id).
            '#^/project/[^/]+$#',
        ],
    ];

    public static function matches(string $method, string $requestUri): bool
    {
        $path = self::path($requestUri);
        $method = strtoupper($method);

        if ($method === 'HEAD') {
            $method = 'GET';
        }

        // CORS preflight requests go to the app that handles the route.
        $methods = $method === 'OPTIONS' ? array_keys(self::ROUTES) : [$method];

        foreach ($methods as $candidate) {
            foreach (self::ROUTES[$candidate] ?? [] as $pattern) {
                if (preg_match($pattern, $path) === 1) {
                    return true;
                }
            }
        }

        return false;
    }

    private static function path(string $requestUri): string
    {
        $path = parse_url($requestUri, PHP_URL_PATH);

        return is_string($path) && $path !== '' ? $path : '/';
    }
}
