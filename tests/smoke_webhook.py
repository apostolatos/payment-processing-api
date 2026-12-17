"""Exercise the local demo endpoint, queue worker and database."""
import hashlib
import hmac
import json
import os
import subprocess
import time
import urllib.request
import uuid

event_id = "smoke-" + uuid.uuid4().hex
amount = 600000000 + (uuid.uuid4().int % 300000000)
payload = json.dumps({
    "event_id": event_id,
    "type": "payment.succeeded",
    "client_id": 1,
    "amount": amount,
}, separators=(",", ":")).encode()
signature = hmac.new(b"replace-this-local-secret", payload, hashlib.sha256).hexdigest()


def send():
    request = urllib.request.Request(
        f"http://127.0.0.1:{os.getenv('APP_PORT', '8092')}/api/webhooks/demo-payments",
        data=payload,
        headers={"Content-Type": "application/json", "X-Demo-Signature": signature},
    )
    with urllib.request.urlopen(request, timeout=10) as response:
        assert response.status == 202


send()
send()
query = (
    "SELECT CONCAT(w.status, ':', (SELECT COUNT(*) FROM payments p "
    "WHERE p.user_id = w.client_id AND p.amount = w.amount)) FROM payment_webhooks w "
    "WHERE w.event_id = '" + event_id + "'"
)
for attempt in range(30):
    result = subprocess.run(
        ["docker", "compose", "exec", "-T", "db", "mysql", "-uapp",
         "-plocal-password", "-N", "-B", "laravel_api", "-e", query],
        capture_output=True, text=True, check=True,
    )
    if result.stdout.strip() == "processed:1":
        break
    time.sleep(1)
else:
    raise RuntimeError("The webhook was not processed by the worker.")

print("Webhook processed once after repeated delivery.")
