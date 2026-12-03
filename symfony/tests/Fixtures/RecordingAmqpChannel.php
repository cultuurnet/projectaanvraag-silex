<?php

namespace App\Tests\Fixtures;

// The method names are those of php-amqplib.
// phpcs:disable PSR1.Methods.CamelCapsMethodName.NotCamelCaps

use App\ArticleLinker\AmqpChannelProviderInterface;
use PhpAmqpLib\Channel\AMQPChannel;
use PhpAmqpLib\Message\AMQPMessage;
use PhpAmqpLib\Wire\AMQPTable;

/**
 * Records the AMQP calls instead of talking to RabbitMQ, like the channel the Silex fixtures were recorded with.

 */
final class RecordingAmqpChannel extends AMQPChannel implements AmqpChannelProviderInterface
{
    /**
     * @var list<array{0: string, 1: mixed}>
     */
    private array $calls = [];

    public function __construct()
    {
    }

    public function __destruct()
    {
    }

    public function getChannel(): AMQPChannel
    {
        return $this;
    }

    /**
     * @return list<array{0: string, 1: mixed}>
     */
    public function getCalls(): array
    {
        return $this->calls;
    }

    /**
     * @param mixed $arguments
     * @param mixed $ticket
     *
     * @return mixed
     */
    public function exchange_declare(
        $exchange,
        $type,
        $passive = false,
        $durable = false,
        $auto_delete = true,
        $internal = false,
        $nowait = false,
        $arguments = [],
        $ticket = null
    ) {
        $this->calls[] = ['exchange_declare', [
            $exchange, $type, $passive, $durable, $auto_delete, $internal, $nowait, $this->table($arguments), $ticket,
        ]];

        return null;
    }

    /**
     * @param mixed $arguments
     * @param mixed $ticket
     *
     * @return mixed
     */
    public function queue_declare(
        $queue = '',
        $passive = false,
        $durable = false,
        $exclusive = false,
        $auto_delete = true,
        $nowait = false,
        $arguments = [],
        $ticket = null
    ) {
        $this->calls[] = ['queue_declare', [
            $queue, $passive, $durable, $exclusive, $auto_delete, $nowait, $this->table($arguments), $ticket,
        ]];

        return [$queue, 0, 0];
    }

    /**
     * @param mixed $arguments
     * @param mixed $ticket
     *
     * @return mixed
     */
    public function queue_bind($queue, $exchange, $routing_key = '', $nowait = false, $arguments = [], $ticket = null)
    {
        $this->calls[] = ['queue_bind', [$queue, $exchange, $routing_key, $nowait, $this->table($arguments), $ticket]];

        return null;
    }

    /**
     * @param AMQPMessage $msg
     * @param mixed $ticket
     */
    public function basic_publish(
        $msg,
        $exchange = '',
        $routing_key = '',
        $mandatory = false,
        $immediate = false,
        $ticket = null
    ): void {
        $properties = $msg->get_properties();
        if (isset($properties['application_headers']) && $properties['application_headers'] instanceof AMQPTable) {
            $properties['application_headers'] = $properties['application_headers']->getNativeData();
        }

        $this->calls[] = ['basic_publish', [
            'body' => $msg->getBody(),
            'properties' => $properties,
            'exchange' => $exchange,
            'routing_key' => $routing_key,
            'mandatory' => $mandatory,
            'immediate' => $immediate,
        ]];
    }

    /**
     * @param mixed $arguments
     *
     * @return mixed
     */
    private function table($arguments)
    {
        return $arguments instanceof AMQPTable ? $arguments->getNativeData() : $arguments;
    }
}
