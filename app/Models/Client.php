<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Client extends Model
{
    protected $fillable = ['name', 'surname'];

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'user_id');
    }

    /** @return HasOne<Payment, $this> */
    public function last_payment(): HasOne
    {
        return $this->hasOne(Payment::class, 'user_id')->orderByDesc('created_at')->orderByDesc('id');
    }
}
