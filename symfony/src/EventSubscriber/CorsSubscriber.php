<?php

namespace App\EventSubscriber;

use App\Cors\Cors;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\Exception\MethodNotAllowedException;
use Symfony\Component\Routing\Exception\ResourceNotFoundException;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Routing\RouterInterface;

/**
 * Answers OPTIONS requests and adds the CORS headers to every response, like the Silex CorsServiceProvider.
 */
final class CorsSubscriber implements EventSubscriberInterface
{
    private Cors $cors;

    private RouterInterface $router;

    public function __construct(Cors $cors, RouterInterface $router)
    {
        $this->cors = $cors;
        $this->router = $router;
    }

    public static function getSubscribedEvents(): array
    {
        return [
            // Before the firewall, because preflight requests never carry the session cookie.
            KernelEvents::REQUEST => ['onKernelRequest', 250],
            KernelEvents::RESPONSE => ['onKernelResponse', 0],
        ];
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        $request = $event->getRequest();
        if (!$event->isMainRequest() || $request->getMethod() !== 'OPTIONS') {
            return;
        }

        $allowedMethods = $this->getAllowedMethods($request->getPathInfo(), $request->getHost(), $request->getScheme());
        if ($allowedMethods === []) {
            return;
        }

        $event->setResponse(new Response('', Response::HTTP_NO_CONTENT, ['Allow' => implode(',', $allowedMethods)]));
    }

    public function onKernelResponse(ResponseEvent $event): void
    {
        if ($event->isMainRequest()) {
            $this->cors->addHeaders($event->getRequest(), $event->getResponse());
        }
    }

    /**
     * @return string[]
     */
    private function getAllowedMethods(string $path, string $host, string $scheme): array
    {
        $originalContext = $this->router->getContext();
        $context = new RequestContext('', 'NOTAMETHOD', $host, $scheme);
        $this->router->setContext($context);

        try {
            $this->router->match($path);
            return [];
        } catch (MethodNotAllowedException $e) {
            return array_values(array_diff($e->getAllowedMethods(), ['OPTIONS']));
        } catch (ResourceNotFoundException $e) {
            return [];
        } finally {
            $this->router->setContext($originalContext);
        }
    }
}
