<?php

namespace App\Tests\EventSubscriber;

use App\EventSubscriber\JsonErrorSubscriber;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Throwable;

final class JsonErrorSubscriberTest extends TestCase
{
    /**
     * @dataProvider exceptions
     */
    public function testItReturnsTheMessageAsJson(Throwable $exception, int $status): void
    {
        $event = $this->event($exception, 'application/json, text/plain, */*');

        (new JsonErrorSubscriber(false))->onKernelException($event);

        $this->assertNotNull($event->getResponse());
        $this->assertSame($status, $event->getResponse()->getStatusCode());
        $this->assertSame('"Oops"', $event->getResponse()->getContent());
    }

    /**
     * @return array<string, array{Throwable, int}>
     */
    public function exceptions(): array
    {
        return [
            'access denied' => [new AccessDeniedHttpException('Oops'), 403],
            'not found' => [new NotFoundHttpException('Oops'), 404],
            'other HTTP exceptions are a 500, like in Silex' => [new MethodNotAllowedHttpException([], 'Oops'), 500],
            'anything else' => [new RuntimeException('Oops'), 500],
        ];
    }

    public function testItIgnoresRequestsThatDontAcceptJson(): void
    {
        $event = $this->event(new RuntimeException('Oops'), 'text/html');

        (new JsonErrorSubscriber(false))->onKernelException($event);

        $this->assertNull($event->getResponse());
    }

    public function testItIgnoresErrorsInDebugMode(): void
    {
        $event = $this->event(new RuntimeException('Oops'), 'application/json');

        (new JsonErrorSubscriber(true))->onKernelException($event);

        $this->assertNull($event->getResponse());
    }

    private function event(Throwable $exception, string $accept): ExceptionEvent
    {
        $request = Request::create('/uitid/user');
        $request->headers->set('Accept', $accept);

        return new ExceptionEvent(
            $this->createMock(HttpKernelInterface::class),
            $request,
            HttpKernelInterface::MAIN_REQUEST,
            $exception
        );
    }
}
