<?php

namespace App\ArticleLinker;

use PhpAmqpLib\Channel\AMQPChannel;
use PhpAmqpLib\Connection\AMQPStreamConnection;

/**
 * Connects to the RabbitMQ of config.yml on first use, like the Silex "rabbit.connection" service.
 */
final class AmqpChannelProvider implements AmqpChannelProviderInterface
{
    /**
     * @var array{host: string, port: int, user: string, password: string, vhost: string}
     */
    private array $config;

    private ?AMQPChannel $channel = null;

    /**
     * @param array{host: string, port: int, user: string, password: string, vhost: string} $config
     */
    public function __construct(array $config)
    {
        $this->config = $config;
    }

    public function getChannel(): AMQPChannel
    {
        if ($this->channel === null) {
            $connection = new AMQPStreamConnection(
                $this->config['host'],
                (string) $this->config['port'],
                $this->config['user'],
                $this->config['password'],
                $this->config['vhost']
            );
            $this->channel = $connection->channel();
        }

        return $this->channel;
    }
}
