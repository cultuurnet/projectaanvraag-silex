<?php

namespace App\Tests\Fixtures;

use Sentry\Event;
use Sentry\EventHint;
use Sentry\EventId;
use Sentry\Severity;
use Sentry\State\Hub;
use Sentry\State\Scope;

/**
 * A Sentry hub without a client that records the messages it would send, with the data of their scope.
 */
final class RecordingSentryHub extends Hub
{
    /**
     * @var list<array{
     *     message: string,
     *     level: string,
     *     tags: array<string, string>,
     *     contexts: array<string, mixed>,
     *     fingerprint: string[]
     * }>
     */
    private array $messages = [];

    private ?Scope $currentScope = null;

    /**
     * @return mixed
     */
    public function withScope(callable $callback)
    {
        return parent::withScope(function (Scope $scope) use ($callback) {
            $this->currentScope = $scope;
            try {
                return $callback($scope);
            } finally {
                $this->currentScope = null;
            }
        });
    }

    public function captureMessage(string $message, ?Severity $level = null, ?EventHint $hint = null): ?EventId
    {
        $event = Event::createEvent();
        if ($this->currentScope !== null) {
            $event = $this->currentScope->applyToEvent($event) ?? $event;
        }

        $this->messages[] = [
            'message' => $message,
            'level' => (string) $level,
            'tags' => $event->getTags(),
            'contexts' => $event->getContexts(),
            'fingerprint' => $event->getFingerprint(),
        ];

        return null;
    }

    /**
     * @return list<array{
     *     message: string,
     *     level: string,
     *     tags: array<string, string>,
     *     contexts: array<string, mixed>,
     *     fingerprint: string[]
     * }>
     */
    public function getMessages(): array
    {
        return $this->messages;
    }
}
