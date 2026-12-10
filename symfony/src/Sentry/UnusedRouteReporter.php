<?php

namespace App\Sentry;

use Sentry\Severity;
use Sentry\State\HubInterface;
use Sentry\State\Scope;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Port of the Silex UnusedRouteReporter: reports calls to routes we believe are no longer used.
 *
 * A route opts in with the default "_unused_route": {route: ..., controller: ...}, the route and controller
 * name it had in Silex, so the reports end up in the same Sentry issue as before.
 */
final class UnusedRouteReporter implements EventSubscriberInterface
{
    private HubInterface $hub;

    public function __construct(HubInterface $hub)
    {
        $this->hub = $hub;
    }

    public static function getSubscribedEvents(): array
    {
        // After the router (priority 32) set the route attributes.
        return [KernelEvents::REQUEST => ['onKernelRequest', 0]];
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        $request = $event->getRequest();
        $unusedRoute = $request->attributes->get('_unused_route');
        if (!$event->isMainRequest() || !is_array($unusedRoute)) {
            return;
        }

        $route = (string) ($unusedRoute['route'] ?? '');
        $controller = (string) ($unusedRoute['controller'] ?? '');
        $method = $request->getMethod();
        $path = $request->getPathInfo();

        $this->hub->withScope(
            function (Scope $scope) use ($request, $route, $controller, $method, $path): void {
                $scope->setTag('unused_route', 'true');
                $scope->setTag('route', $route);
                $scope->setTag('controller', $controller);
                $scope->setContext('request_info', [
                    'method' => $method,
                    'path' => $path,
                    'user_agent' => $request->headers->get('User-Agent'),
                    'referer' => $request->headers->get('Referer'),
                ]);
                $scope->setFingerprint(['unused-route', $route]);

                $this->hub->captureMessage(
                    sprintf('Possibly unused endpoint called: %s %s (%s)', $method, $path, $controller),
                    Severity::warning()
                );
            }
        );
    }
}
