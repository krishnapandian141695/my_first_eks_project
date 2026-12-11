<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class UsageEvent extends Model
{
    use SoftDeletes;
    protected $fillable = [
        'merchant_id', 'customer_id', 'subscription_id', 'quantity', 'occurred_at', 'idempotency_key',
    ];

    protected $casts = ['occurred_at' => 'datetime'];

    public function customer(): BelongsTo { return $this->belongsTo(Customer::class); }
    public function merchant(): BelongsTo { return $this->belongsTo(Merchant::class); }
}
