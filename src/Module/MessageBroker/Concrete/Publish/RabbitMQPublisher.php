<?php

namespace Wilf\MessageBrokerApp\Module\MessageBroker\Concrete\Publish;

use Wilf\MessageBrokerApp\Module\MessageBroker\Interface\Publisher;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;

class RabbitMQPublisher
{
    private $connection;
    private $channel;
    private const EXCHANGE_NAME = 'jobs';

    public function __construct(string $host, int $port, string $user, string $password, string $vhost)
    {
        $this->connection = new AMQPStreamConnection($host, $port, $user, $password, $vhost);
        $this->channel = $this->connection->channel();

        $this->channel->exchange_declare(
            self::EXCHANGE_NAME,
            'topic',
            false,  // passive
            true,   // durable
            false   // auto-delete
        );
    }

    public function publish(array $payload): void
    {
        $routingKey = $payload['routing_key']
            ?? throw new \InvalidArgumentException('routing_key missing from payload');

        $message = new AMQPMessage(
            json_encode($payload),
            ['delivery_mode' => AMQPMessage::DELIVERY_MODE_PERSISTENT]
        );

        $this->channel->basic_publish($message, self::EXCHANGE_NAME, $routingKey);
    }

    public function close(): void
    {
        $this->channel->close();
        $this->connection->close();
    }
}