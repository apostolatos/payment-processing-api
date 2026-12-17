<?php

namespace App\Http\Controllers;

use App\Data\PaymentWebhookData;
use App\Jobs\ProcessPaymentWebhook;
use App\Models\PaymentWebhook;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class PaymentWebhookController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $secret = config('services.demo_webhook.secret');
        if (! is_string($secret) || $secret === '') {
            return response()->json(['error' => 'Webhook is not configured.'], Response::HTTP_SERVICE_UNAVAILABLE);
        }

        $signature = $request->header('X-Demo-Signature', '');
        $expected = hash_hmac('sha256', $request->getContent(), $secret);
        if (! hash_equals($expected, $signature)) {
            return response()->json(['error' => 'Invalid signature.'], Response::HTTP_UNAUTHORIZED);
        }
        if (! $request->isJson()) {
            return response()->json(['error' => 'Expected JSON.'], Response::HTTP_UNSUPPORTED_MEDIA_TYPE);
        }

        $validator = Validator::make($request->all(), PaymentWebhookData::rules());
        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $data = PaymentWebhookData::fromValidated($validator->validated());
        $payloadHash = hash('sha256', $request->getContent());
        $event = PaymentWebhook::query()->firstOrCreate(
            ['event_id' => $data->eventId],
            [
                'payload_hash' => $payloadHash,
                'client_id' => $data->clientId,
                'amount' => $data->amount,
                'status' => PaymentWebhook::STATUS_PENDING,
            ],
        );

        if (! hash_equals($event->payload_hash, $payloadHash)) {
            return response()->json(['error' => 'Event ID already belongs to a different payload.'], Response::HTTP_CONFLICT);
        }

        if ($event->status !== PaymentWebhook::STATUS_PROCESSED) {
            try {
                ProcessPaymentWebhook::dispatch($event->getKey());
            } catch (Throwable $exception) {
                report($exception);

                return response()->json(['error' => 'Queue unavailable; retry the webhook.'], Response::HTTP_SERVICE_UNAVAILABLE);
            }
        }

        return response()->json(['event_id' => $data->eventId, 'status' => $event->status], Response::HTTP_ACCEPTED);
    }
}
