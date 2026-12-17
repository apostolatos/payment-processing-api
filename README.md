# Client Payments

A small Laravel application that lists clients and their latest payment. A date range filters the payments shown for each client; clients without a matching payment remain in the list. The data and seed examples come from the original application. The page uses the bundled CSS and has no JavaScript build step.

This version also includes a **local demo** of a signed payment webhook processed through RabbitMQ. It does not charge cards or connect to a payment provider. Its payload and signature are intentionally specific to this demo; they are not an EveryPay integration.

## Run locally

Requires Docker and Docker Compose.

```sh
cp .env.example .env
docker compose build
docker compose run --rm --no-deps app composer install
docker compose up -d --wait
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
```

Open [localhost:8092](http://localhost:8092). The example credentials and webhook secret are for local use only. Set `APP_PORT`, `APP_UID` and `APP_GID` if needed.

The original database schema is retained and a webhook table is added by migration. Back up existing data before upgrading; an upgrade of a real existing installation has not been tested. The sample seeder is intended for a fresh local database.

## Demo webhook

The endpoint is `POST /api/webhooks/demo-payments`. It accepts a JSON event with an existing `client_id`, a unique `event_id`, the type `payment.succeeded` and a positive integer `amount`. The amount follows the original application's integer representation; no currency conversion is performed.

The `X-Demo-Signature` header is the lowercase HMAC-SHA256 hex digest of the exact request body using `DEMO_WEBHOOK_SECRET`. An unset secret disables the endpoint. For a seeded local database, this example uses Python to send a signed event:

```sh
python3 tests/smoke_webhook.py
```

The example sends the same event twice and checks that one payment is recorded. It requires the default local secret and Docker Compose.

The endpoint stores the event before submitting a job. Duplicate event IDs with the same body can be submitted again; a changed body with the same ID returns 409. The worker locks the event row and creates the payment and marks the event processed in one database transaction. If a job runs more than once, it does not create another payment. A queue connection error returns 503 so the sender can retry. Laravel records failed jobs after the configured attempts; inspect them with `php artisan queue:failed`.

This is a demo, not a payment system. There is no transactional outbox or publisher confirmation guaranteeing delivery between the database and RabbitMQ; pending events need operational reconciliation. There is no timestamp-based replay window, key rotation, authentication for the client list, or real provider verification. Do not expose it or use real payment data.

## Checks

```sh
docker compose exec app vendor/bin/phpunit
docker compose exec app vendor/bin/phpstan analyse --no-progress --memory-limit=512M
docker compose exec app vendor/bin/pint --test
docker compose exec app composer audit --locked
python3 tests/smoke_webhook.py
```

PHPUnit uses an in-memory SQLite database. The smoke check and GitHub Actions also exercise MySQL and RabbitMQ. The Docker credentials and seed data are disposable local examples.
