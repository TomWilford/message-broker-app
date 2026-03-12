# Message Broker Demo

A quick demo using php to post messages to RabbitMQ and consume them with python, using the topic exchange type.

## Get started
1. `docker compose up`
2. `docker compose exec app composer install`

## Usage
In a different terminal window start the python consumer
```shell
docker compose exec app python3 bin/consumer.py "job.image.*"
```

In your browser visit `http://localhost:8787`

