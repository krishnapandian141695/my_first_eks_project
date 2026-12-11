<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    use SoftDeletes;
    protected $fillable = ['merchant_id', 'name'];

    public function merchant(): BelongsTo { return $this->belongsTo(Merchant::class); }
    public function subscriptions(): HasMany { return $this->hasMany(Subscription::class); }
    public function usageEvents(): HasMany { return $this->hasMany(UsageEvent::class); }
    public function usageDailyAggregates(): HasMany { return $this->hasMany(UsageDailyAggregate::class); }
}
