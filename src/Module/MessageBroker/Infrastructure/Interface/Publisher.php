<?php

namespace Wilf\MessageBrokerApp\Module\MessageBroker\Infrastructure\Interface;

interface Publisher
{
    public function publish(string $message);
}
