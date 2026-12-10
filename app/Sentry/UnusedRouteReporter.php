<?php

namespace CultuurNet\ProjectAanvraag\Sentry;

use Sentry\Severity;
use Sentry\State\Scope;
use Symfony\Component\HttpFoundation\Request;

use function Sentry\captureMessage;
use function Sentry\withScope;

/**
 * Route "before" middleware that reports calls to routes we believe are no longer used.
 *
 * Used to verify dead endpoints before the Symfony migration. The request itself is not altered.
 */
final class UnusedRouteReporter
{
    public function __invoke(Request $request): void
    {
        $route = (string) $request->attributes->get('_route');
        $controller = (string) $request->attributes->get('_controller');
        $method = $request->getMethod();
        $path = $request->getPathInfo();

        withScope(
            function (Scope $scope) use ($request, $route, $controller, $method, $path): void {
                $scope->setTag('unused_route', 'true');
                $scope->setTag('route', $route);
                $scope->setTag('controller', $controller);
                $scope->setContext(
                    'request_info',
                    [
                        'method' => $method,
                        'path' => $path,
                        'user_agent' => $request->headers->get('User-Agent'),
                        'referer' => $request->headers->get('Referer'),
                    ]
                );
                $scope->setFingerprint(['unused-route', $controller]);

                captureMessage(
                    sprintf('Possibly unused endpoint called: %s %s (%s)', $method, $path, $controller),
                    Severity::warning()
                );
            }
        );
    }
}
