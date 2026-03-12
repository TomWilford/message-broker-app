import pika
import sys
import os

# Map of binding patterns to named durable queues
QUEUE_BINDINGS = {
    'job.image.*': 'queue.image',
    'job.email.*': 'queue.email',
}

def get_queue_config(pattern: str) -> tuple[str, str]:
    if pattern not in QUEUE_BINDINGS:
        print(f"Unknown pattern '{pattern}'. Available: {list(QUEUE_BINDINGS.keys())}")
        sys.exit(1)
    return pattern, QUEUE_BINDINGS[pattern]


def callback(ch, method, properties, body):
    import json
    payload = json.loads(body)
    print(f"[{method.routing_key}] Received: {payload}")
    # Do your work here...
    ch.basic_ack(delivery_tag=method.delivery_tag)


def main():
    if len(sys.argv) != 2:
        print("Usage: python consumer.py <binding_pattern>")
        print("Example: python consumer.py 'job.image.*'")
        sys.exit(1)

    pattern = sys.argv[1]
    binding_pattern, queue_name = get_queue_config(pattern)

    rmq_host = os.getenv('RMQ_URL', 'rabbitmq')
    rmq_port = int(os.getenv('RMQ_PORT', 5672))
    rmq_user = os.getenv('RMQ_USER', 'guest')
    rmq_pass = os.getenv('RMQ_PASS', 'guest')
    rmq_vhost = os.getenv('RMQ_VHOST', '/')

    credentials = pika.PlainCredentials(rmq_user, rmq_pass)
    parameters = pika.ConnectionParameters(
        host=rmq_host,
        port=rmq_port,
        virtual_host=rmq_vhost,
        credentials=credentials
    )

    connection = pika.BlockingConnection(parameters)
    channel = connection.channel()

    channel.exchange_declare(exchange='jobs', exchange_type='topic', durable=True)

    # Declare the named, durable queue — safe to call multiple times
    channel.queue_declare(queue=queue_name, durable=True)
    channel.queue_bind(exchange='jobs', queue=queue_name, routing_key=binding_pattern)

    # Only grab one message at a time per worker
    channel.basic_qos(prefetch_count=1)
    channel.basic_consume(queue=queue_name, on_message_callback=callback)

    print(f"Worker listening on '{queue_name}' (pattern: {binding_pattern})")
    channel.start_consuming()


if __name__ == '__main__':
    main()