# Message Broker Demo

A quick demo using php to post messages to RabbitMQ and consume them with python, using the topic exchange type.

## Get started
1. `docker compose up`
2. `docker compose exec app composer install`

## Usage
In your browser visit `http://localhost:8787` to queue 2 image and 1 email jobs. The php application declares queues 
for all message types. 
Or visit `http://localhost:8787/report` to queue a single report job.

### Scenarios
#### Basic
This is a single queue/worker instance. All messages are sent to the same queue.

`docker compose exec app python3 bin/consumer.py "app.all" "app.#"`

---

#### Specialised
If there's a job that needs to be prioritised. Add declare all queue/binding instances for one worker...

`docker compose exec app python3 bin/consumer.py "app.v1.email" "app.v1.email.*" "app.v1.sms" "app.v1.sms.*"`

...and as many specialised worker(s) as you need for the prioritised job.

`docker compose exec app python3 bin/consumer.py "app.v1.image" "app.v1.image.*"`
`docker compose exec app python3 bin/consumer.py "app.v1.image" "app.v1.image.*"`
`docker compose exec app python3 bin/consumer.py "app.v1.image" "app.v1.image.*"`

---

#### New job added without a worker

There are existing workers set up for jobs...

`docker compose exec app python3 bin/consumer.py "app.v1.email" "app.v1.email.*" "app.v1.sms" "app.v1.sms.*"`

`docker compose exec app python3 bin/consumer.py "app.v1.image" "app.v1.image.*"`

...but the development team adds a new job without telling the systems team. Don't worry. The publisher declares 
all queues known to the code. The systems team can run this to find all queues with messages, but no consumers:

`docker compose exec app sh bin/workerless-queues.sh`

---

#### Migrating to v2

Declare all new v2 bindings...

`docker compose exec app python3 bin/consumer.py "app.v2.email" "app.v2.email.*" "app.v2.sms" "app.v2.sms.*"`

`docker compose exec app python3 bin/consumer.py "app.v2.image" "app.v2.image.*"`

...create new "all" queue to drain remaining v1 messages...

`docker compose exec app python3 bin/consumer.py "app.v1.all" "app.v1.#"`

...delete existing v1 queues...

```shell
curl -u guest:guest -X DELETE http://localhost:15672/api/queues/%2F/app.v1.image
curl -u guest:guest -X DELETE http://localhost:15672/api/queues/%2F/app.v1.email
curl -u guest:guest -X DELETE http://localhost:15672/api/queues/%2F/app.v1.sms
curl -u guest:guest -X DELETE http://localhost:15672/api/queues/%2F/app.v1.report
```
...then stop the v1 worker when the queue app.v1.all queue is empty.
