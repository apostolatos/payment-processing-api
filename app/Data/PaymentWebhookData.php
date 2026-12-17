<?php

namespace App\Data;

final readonly class PaymentWebhookData
{
    public const TYPE_SUCCEEDED = 'payment.succeeded';

    public function __construct(
        public string $eventId,
        public int $clientId,
        public int $amount,
    ) {}

    /** @param array{event_id: string, client_id: int, amount: int} $validated */
    public static function fromValidated(array $validated): self
    {
        return new self($validated['event_id'], (int) $validated['client_id'], (int) $validated['amount']);
    }

    /** @return array<string, list<string>> */
    public static function rules(): array
    {
        return [
            'event_id' => ['required', 'string', 'max:100'],
            'type' => ['required', 'in:'.self::TYPE_SUCCEEDED],
            'client_id' => ['required', 'integer', 'min:1', 'exists:clients,id'],
            'amount' => ['required', 'integer', 'min:1', 'max:1000000000'],
        ];
    }
}
