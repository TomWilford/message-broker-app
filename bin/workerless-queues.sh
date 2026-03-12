# Check for queues with no consumers
curl -u guest:guest http://host.docker.internal:15672/api/queues | \
  python3 -c "
import json, sys
queues = json.load(sys.stdin)
unhandled = [q['name'] for q in queues if q['consumers'] == 0 and q['messages'] > 0]
if unhandled:
    print('WARNING: Queues with messages but no consumers:')
    [print(f'  {q}') for q in unhandled]
"