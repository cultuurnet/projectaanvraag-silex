<?php

namespace App\ArticleLinker;

use PhpAmqpLib\Channel\AMQPChannel;

interface AmqpChannelProviderInterface
{
    public function getChannel(): AMQPChannel;
}
