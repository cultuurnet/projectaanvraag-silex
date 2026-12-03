<?php

namespace App\LegacyWidget;

use CultuurNet\ProjectAanvraag\Widget\Event\SearchResultsQueryAlter;
use CultuurNet\ProjectAanvraag\Widget\EventListener\SearchResultsQueryAlterListener;
use SimpleBus\Message\Bus\Middleware\MessageBusMiddleware;

/**
 * Sends SearchResultsQueryAlter events to their listener, like the synchronous Silex event bus.
 */
final class SearchResultsQueryAlterMiddleware implements MessageBusMiddleware
{
    private SearchResultsQueryAlterListener $listener;

    public function __construct(SearchResultsQueryAlterListener $listener)
    {
        $this->listener = $listener;
    }

    public function handle(object $message, callable $next): void
    {
        if ($message instanceof SearchResultsQueryAlter) {
            $this->listener->handle($message);
        }

        $next($message);
    }
}
