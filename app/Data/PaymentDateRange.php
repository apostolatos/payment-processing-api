<?php

namespace App\Data;

use Carbon\CarbonImmutable;

final readonly class PaymentDateRange
{
    public function __construct(
        public CarbonImmutable $from,
        public CarbonImmutable $to,
    ) {}

    /** @param array{from_date: string, to_date: string} $validated */
    public static function fromValidated(array $validated): self
    {
        return new self(
            CarbonImmutable::parse($validated['from_date'])->startOfDay(),
            CarbonImmutable::parse($validated['to_date'])->endOfDay(),
        );
    }

    /** @return array{from_date: list<string>, to_date: list<string>} */
    public static function rules(): array
    {
        return [
            'from_date' => ['required', 'date_format:Y-m-d'],
            'to_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:from_date'],
        ];
    }
}
