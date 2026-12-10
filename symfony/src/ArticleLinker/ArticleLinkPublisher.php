<?php

namespace App\ArticleLinker;

use PhpAmqpLib\Message\AMQPMessage;
use PhpAmqpLib\Wire\AMQPTable;

/**
 * Publishes the ArticleLinkCreated event of Silex to RabbitMQ, for the Silex consumer (projectaanvraag:consumer).
 *
 * The message, routing key and declarations are those of the Silex RabbitMQDelayedPublisher with the
 * php-amqplib/rabbitmq-bundle producer, see tests/Fixtures/article_links. One difference: the exchange is
 * declared before the queue of failed messages is bound to it, so this also works on a new RabbitMQ.
 */
final class ArticleLinkPublisher
{
    private const MESSAGE_TYPE = 'CultuurNet\ProjectAanvraag\ArticleLinker\Event\ArticleLinkCreated';
    // The default of ArticleLinkCreated, in milliseconds.
    private const DELAY = 5;
    private const QUEUE = 'projectaanvraag';
    private const ROUTING_KEY = 'asynchronous_commands';
    private const FAILED_QUEUE = 'projectaanvraag_failed';

    private AmqpChannelProviderInterface $channelProvider;

    private string $exchange;

    private bool $disableDelay;

    private bool $declared = false;

    public function __construct(AmqpChannelProviderInterface $channelProvider, string $exchange, bool $disableDelay)
    {
        $this->channelProvider = $channelProvider;
        $this->exchange = $exchange;
        $this->disableDelay = $disableDelay;
    }

    public function publish(string $url, string $cdbid): void
    {
        $this->declare();

        // The JMS serialization of ArticleLinkCreated in the SimpleBus envelope. Silex never sets
        // "project_active", so the consumer always uses the test article linker API.
        $message = (string) json_encode([
            'attempts' => null,
            'delay' => self::DELAY,
            'cdbid' => $cdbid,
            'url' => $url,
            'project_active' => null,
        ]);
        $envelope = (string) json_encode([
            'message_type' => self::MESSAGE_TYPE,
            'serialized_message' => $message,
        ]);

        $amqpMessage = new AMQPMessage($envelope, ['content_type' => 'text/plain', 'delivery_mode' => 2]);
        $amqpMessage->set('application_headers', new AMQPTable(['x-delay' => self::DELAY]));

        $this->channelProvider->getChannel()->basic_publish($amqpMessage, $this->exchange, self::ROUTING_KEY);
    }

    private function declare(): void
    {
        if ($this->declared) {
            return;
        }

        $channel = $this->channelProvider->getChannel();

        // Silex passed null for "no arguments" to php-amqplib, which accepts it.
        if ($this->disableDelay) {
            // @phpstan-ignore argument.type
            $channel->exchange_declare($this->exchange, 'topic', false, true, false, false, false, null, null);
        } else {
            $arguments = new AMQPTable(['x-delayed-type' => 'direct']);
            $type = 'x-delayed-message';
            $channel->exchange_declare($this->exchange, $type, false, true, false, false, false, $arguments, null);
        }

        $failedArguments = new AMQPTable(['routing_keys' => [self::FAILED_QUEUE]]);
        $channel->queue_declare(self::FAILED_QUEUE, false, true, false, false, false, $failedArguments, null);
        $channel->queue_bind(self::FAILED_QUEUE, $this->exchange, self::FAILED_QUEUE, false, [], null);

        // @phpstan-ignore argument.type
        $channel->queue_declare(self::QUEUE, false, true, false, false, false, null, null);
        $channel->queue_bind(self::QUEUE, $this->exchange, self::ROUTING_KEY, false, [], null);

        $this->declared = true;
    }
}
