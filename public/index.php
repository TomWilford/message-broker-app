<?php

use Wilf\MessageBrokerApp\Module\MessageBroker\Concrete\Publish\RabbitMQPublisher;

require __DIR__ . '/../vendor/autoload.php';

$env = Dotenv\Dotenv::createImmutable(__DIR__ . '/../');
$env->load();

app()->get('/', function () {
    $publisher = new RabbitMQPublisher(
        _env('RMQ_URL'),
        _env('RMQ_PORT'),
        _env('RMQ_USER'),
        _env('RMQ_PASS'),
        _env('RMQ_VHOST'),
    );

    $publisher->publish(['routing_key' => 'job.image.resize',  'file' => 'photo.jpg']);
    $publisher->publish(['routing_key' => 'job.email.welcome', 'to' => 'user@example.com']);
    $publisher->publish(['routing_key' => 'job.image.convert', 'file' => 'doc.png']);
    $publisher->close();

    response()->json([
        'success' => true,
        'message' => 'Published 3 jobs',
    ]);
});

app()->run();
