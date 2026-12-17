<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentWebhook extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_PROCESSED = 'processed';

    protected $fillable = ['event_id', 'payload_hash', 'client_id', 'amount', 'status', 'payment_id'];
}
