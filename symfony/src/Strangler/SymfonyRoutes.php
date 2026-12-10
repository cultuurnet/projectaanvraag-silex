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
            '#^/widgets/api/project/[^/]+/widget-page/[^/]+/(publish|revert|upgrade)$#',
            '#^/upload$#',
        ],
        'PUT' => [
            '#^/widgets/api/project/[^/]+/widget-page$#',
        ],
        'DELETE' => [
            '#^/widgets/api/project/[^/]+/widget-page/[^/]+$#',
        ],
        'GET' => [
            '#^/symfony/health$#',
            '#^/uitid/user$#',
            '#^/uitid/logout$#',
            // GET /project/{id}. "/project/{uuid}/widget/" stays on Silex (it has a slash after the id).
            '#^/project/[^/]+$#',
            '#^/widgets/api/widget-types$#',
            '#^/widgets/api/css-stats$#',
            '#^/widgets/layout/(v3/)?[^/.]+\.js$#',
            '#^/widgets/autocomplete/regions/[^/]+(/[^/]+)?$#',
            '#^/event/[^/]+$#',
            '#^/widgets/api/project/[^/]+/widget-page(/[^/]+)?$#',
            '#^/widgets/api/render/[^/]+/[^/]+(/draft|/detail|/search-results-with-facets|/tips-embed/[^/]+)?$#',
        ],
    ];

    /**
     * @param string|null $preflightMethod The Access-Control-Request-Method header of a CORS preflight request.
     */
    public static function matches(string $method, string $requestUri, ?string $preflightMethod = null): bool
    {
        $path = self::path($requestUri);
        $method = self::normalize($method);

        // A CORS preflight request goes to the app that handles the method it asks for, because Silex
        // still handles other methods on some paths. Without that header, any ported method counts.
        $methods = [$method];
        if ($method === 'OPTIONS') {
            $methods = $preflightMethod !== null && $preflightMethod !== ''
                ? [self::normalize($preflightMethod)]
                : array_keys(self::ROUTES);
        }

        foreach ($methods as $candidate) {
            foreach (self::ROUTES[$candidate] ?? [] as $pattern) {
                if (preg_match($pattern, $path) === 1) {
                    return true;
                }
            }
        }

        return false;
    }

    private static function normalize(string $method): string
    {
        $method = strtoupper($method);

        return $method === 'HEAD' ? 'GET' : $method;
    }

    private static function path(string $requestUri): string
    {
        $path = parse_url($requestUri, PHP_URL_PATH);

        return is_string($path) && $path !== '' ? $path : '/';
    }
}
