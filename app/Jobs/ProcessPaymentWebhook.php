<?php

namespace App\Jobs;

use App\Models\Client;
use App\Models\PaymentWebhook;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

class ProcessPaymentWebhook implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $webhookId) {}

    public function handle(): void
    {
        DB::transaction(function (): void {
            $event = PaymentWebhook::query()->lockForUpdate()->findOrFail($this->webhookId);
            if ($event->status === PaymentWebhook::STATUS_PROCESSED) {
                return;
            }

            $client = Client::query()->findOrFail($event->client_id);
            $payment = $client->payments()->create(['amount' => $event->amount]);
            $event->update([
                'payment_id' => $payment->getKey(),
                'status' => PaymentWebhook::STATUS_PROCESSED,
            ]);
        });
    }
}
