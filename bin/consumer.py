import pika
import sys
import json

EXCHANGE_NAME = 'jobs'

def get_queue_name(pattern: str) -> str:
    parts = pattern.split('.')
    if parts[-1] in ('*', '#') or len(parts) == 2:
        # "job.*" or "job.#" -> "queue.all"
        # "job.image.*" -> "queue.image"
        return 'queue.all' if parts[-1] in ('*', '#') else f"queue.{parts[1]}"
    return f"queue.{'.'.join(parts[1:])}"

def callback(ch, method, properties, body):
    payload = json.loads(body)
    print(f"[{method.routing_key}] Received: {payload}")
    # Do your work here...
    ch.basic_ack(delivery_tag=method.delivery_tag)

def main():
    if len(sys.argv) < 2:
        print("Usage: python consumer.py <pattern> [pattern2 pattern3 ...]")
        print("Examples:")
        print("  python consumer.py 'job.*'")
        print("  python consumer.py 'job.image.*' 'job.email.*'")
        sys.exit(1)

    patterns = sys.argv[1:]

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
    channel.basic_qos(prefetch_count=1)

    for pattern in patterns:
            queue_name = get_queue_name(pattern)
            channel.queue_declare(queue=queue_name, durable=True)
            channel.queue_bind(exchange=EXCHANGE_NAME, queue=queue_name, routing_key=pattern)
            channel.basic_consume(queue=queue_name, on_message_callback=callback)
            print(f"Listening on '{queue_name}' (pattern: {pattern})")

        channel.start_consuming()

    if __name__ == '__main__':
        main()