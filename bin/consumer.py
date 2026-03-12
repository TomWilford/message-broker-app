import pika
import sys
import json
import os
from dotenv import load_dotenv

load_dotenv()

EXCHANGE_NAME = 'jobs'

def get_connection() -> pika.BlockingConnection:
    credentials = pika.PlainCredentials(
        username=os.getenv('RMQ_USER', 'guest'),
        password=os.getenv('RMQ_PASS', 'guest')
    )
    parameters = pika.ConnectionParameters(
        host=os.getenv('RMQ_URL', 'rabbitmq'),
        port=int(os.getenv('RMQ_PORT', 5672)),
        virtual_host=os.getenv('RMQ_VHOST', '/'),
        credentials=credentials
    )
    return pika.BlockingConnection(parameters)

def parse_args(args: list[str]) -> list[tuple[str, str]]:
    """
    Expects pairs of arguments: queue_name binding_pattern
    e.g. "app.v1.image" "app.v1.image.*" "app.v1.email" "app.v1.email.*"
    """
    if len(args) % 2 != 0:
        print("Error: Arguments must be pairs of <queue_name> <binding_pattern>")
        print("Usage: python consumer.py <queue_name> <binding_pattern> [queue_name binding_pattern ...]")
        print("Example: python consumer.py 'app.v1.image' 'app.v1.image.*' 'app.v1.email' 'app.v1.email.*'")
        sys.exit(1)

    return [(args[i], args[i + 1]) for i in range(0, len(args), 2)]

def callback(ch, method, properties, body):
    payload = json.loads(body)
    print(f"[{method.routing_key}] Received: {payload}")
    ch.basic_ack(delivery_tag=method.delivery_tag)

def main():
    if len(sys.argv) < 3:
        print("Usage: python consumer.py <queue_name> <binding_pattern> [queue_name binding_pattern ...]")
        print("Example: python consumer.py 'app.v1.image' 'app.v1.image.*'")
        sys.exit(1)

    bindings = parse_args(sys.argv[1:])

    connection = get_connection()
    channel = connection.channel()
    channel.exchange_declare(exchange=EXCHANGE_NAME, exchange_type='topic', durable=True)
    channel.basic_qos(prefetch_count=1)

    for queue_name, binding_pattern in bindings:
        channel.queue_declare(queue=queue_name, durable=True)
        channel.queue_bind(exchange=EXCHANGE_NAME, queue=queue_name, routing_key=binding_pattern)
        channel.basic_consume(queue=queue_name, on_message_callback=callback)
        print(f"Listening on '{queue_name}' (pattern: {binding_pattern})")

    channel.start_consuming()

if __name__ == '__main__':
    main()