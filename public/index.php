<?php

use Wilf\MessageBrokerApp\Module\MessageBroker\Domain\RouteKey;
use Wilf\MessageBrokerApp\Module\MessageBroker\Infrastructure\Concrete\Publish\RabbitMQPublisher;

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

    $publisher->publish(['routing_key' => RouteKey::IMAGE_RESIZE->value,  'file' => 'photo.jpg']);
    $publisher->publish(['routing_key' => RouteKey::EMAIL_WELCOME->value, 'to' => 'user@example.com']);
    $publisher->publish(['routing_key' => RouteKey::IMAGE_CONVERT->value, 'file' => 'doc.png']);
    $publisher->close();

    response()->json([
        'success' => true,
        'message' => 'Published standard jobs',
    ]);
});

app()->get('/report', function () {
    $publisher = new RabbitMQPublisher(
        _env('RMQ_URL'),
        _env('RMQ_PORT'),
        _env('RMQ_USER'),
        _env('RMQ_PASS'),
        _env('RMQ_VHOST'),
    );

    $publisher->publish(['routing_key' => RouteKey::REPORT_EXPORT_EXCEL->value,  'file' => 'report.xlsx']);
    $publisher->close();

    response()->json([
        'success' => true,
        'message' => 'Published excel job',
    ]);
});

app()->run();
