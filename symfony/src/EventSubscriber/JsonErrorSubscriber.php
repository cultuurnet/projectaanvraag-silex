<?php

namespace App\EventSubscriber;

use App\Exception\ValidationException;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Port of the Silex CultuurNet\ProjectAanvraag\ErrorHandler\JsonErrorHandler: when debug is off, requests that
 * accept JSON get the exception message as a JSON string.
 */
final class JsonErrorSubscriber implements EventSubscriberInterface
{
    private bool $debug;

    public function __construct(bool $debug)
    {
        $this->debug = $debug;
    }

    public static function getSubscribedEvents(): array
    {
        // After the firewall turns security exceptions into HTTP exceptions (priority 1), before Symfony's
        // own error page (priority -128).
        return [KernelEvents::EXCEPTION => ['onKernelException', -64]];
    }

    public function onKernelException(ExceptionEvent $event): void
    {
        if ($this->debug || !in_array('application/json', $event->getRequest()->getAcceptableContentTypes(), true)) {
            return;
        }

        $exception = $event->getThrowable();
        if ($exception instanceof ValidationException) {
            $event->setResponse(new JsonResponse(
                ['code' => $exception->getValidationCode(), 'message' => $exception->getMessage()],
                400
            ));
            return;
        }

        if ($exception instanceof AccessDeniedHttpException) {
            $status = 403;
        } elseif ($exception instanceof NotFoundHttpException) {
            $status = 404;
        } else {
            $status = 500;
        }

        $event->setResponse(new JsonResponse($exception->getMessage(), $status));
    }
}
