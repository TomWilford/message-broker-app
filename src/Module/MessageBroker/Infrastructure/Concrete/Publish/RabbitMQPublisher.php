<?php

namespace Wilf\MessageBrokerApp\Module\MessageBroker\Infrastructure\Concrete\Publish;

use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;
use Wilf\MessageBrokerApp\Module\MessageBroker\Domain\RouteKey;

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

        $this->declareAllQueues();
    }

    private function declareAllQueues(): void
    {
        foreach (RouteKey::getQueueWithBinding() as $queueName => $bindingKey) {
            $this->channel->queue_declare($queueName, false, true, false, false);
            $this->channel->queue_bind($queueName, self::EXCHANGE_NAME, $bindingKey);
        }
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