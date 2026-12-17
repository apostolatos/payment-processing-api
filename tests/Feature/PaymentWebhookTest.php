<?php

namespace Tests\Feature;

use App\Jobs\ProcessPaymentWebhook;
use App\Models\Client;
use App\Models\PaymentWebhook;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class PaymentWebhookTest extends TestCase
{
    use RefreshDatabase;

    private function sendEvent(array $payload, ?string $signature = null)
    {
        $body = json_encode($payload, JSON_THROW_ON_ERROR);

        return $this->call('POST', '/api/webhooks/demo-payments', server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_DEMO_SIGNATURE' => $signature ?? hash_hmac('sha256', $body, 'test-secret'),
        ], content: $body);
    }

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.demo_webhook.secret' => 'test-secret']);
    }

    public function test_rejects_unsigned_and_invalid_events(): void
    {
        Queue::fake();
        $client = Client::create(['name' => 'Jane', 'surname' => 'Doe']);
        $payload = ['event_id' => 'evt-1', 'type' => 'payment.succeeded', 'client_id' => $client->id, 'amount' => 100];
        $this->sendEvent($payload, 'wrong')->assertUnauthorized();
        $payload['amount'] = -1;
        $this->sendEvent($payload)->assertUnprocessable();
        $this->assertDatabaseCount('payment_webhooks', 0);
        Queue::assertNothingPushed();
    }

    public function test_unconfigured_secret_disables_the_webhook(): void
    {
        Queue::fake();
        config(['services.demo_webhook.secret' => '']);
        $this->sendEvent(['event_id' => 'evt-1'])->assertServiceUnavailable();
        $this->assertDatabaseCount('payment_webhooks', 0);
        Queue::assertNothingPushed();
    }

    public function test_queue_failure_returns_retryable_response_and_retains_event(): void
    {
        Queue::shouldReceive('push')->andThrow(new \RuntimeException('Queue unavailable'));
        $client = Client::create(['name' => 'Jane', 'surname' => 'Doe']);
        $payload = ['event_id' => 'evt-queue', 'type' => 'payment.succeeded', 'client_id' => $client->id, 'amount' => 100];

        $this->sendEvent($payload)->assertServiceUnavailable();
        $this->assertDatabaseHas('payment_webhooks', ['event_id' => 'evt-queue', 'status' => PaymentWebhook::STATUS_PENDING]);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_delivery_and_reprocessing_are_idempotent(): void
    {
        Queue::fake();
        $client = Client::create(['name' => 'Jane', 'surname' => 'Doe']);
        $payload = ['event_id' => 'evt-1', 'type' => 'payment.succeeded', 'client_id' => $client->id, 'amount' => 100];
        $this->sendEvent($payload)->assertAccepted();
        $this->sendEvent($payload)->assertAccepted();
        $event = PaymentWebhook::query()->firstOrFail();
        (new ProcessPaymentWebhook($event->id))->handle();
        (new ProcessPaymentWebhook($event->id))->handle();
        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseHas('payment_webhooks', ['event_id' => 'evt-1', 'status' => PaymentWebhook::STATUS_PROCESSED]);
        $payload['amount'] = 200;
        $this->sendEvent($payload)->assertConflict();
    }
}
