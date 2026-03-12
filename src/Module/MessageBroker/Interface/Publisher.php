<?php

namespace Wilf\MessageBrokerApp\Module\MessageBroker\Interface;

interface Publisher
{
    public function publish(string $message);
}
