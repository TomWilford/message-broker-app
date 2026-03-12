<?php

namespace Wilf\MessageBrokerApp\Module\MessageBroker\Domain;

enum QueueName: string
{
    case IMAGE = 'image';
    case EMAIL = 'email';
    case SMS = 'sms';
    case REPORT = 'report';
}
