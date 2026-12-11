<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;
use Illuminate\Database\Eloquent\SoftDeletes;

class Plan extends Model
{
    use SoftDeletes;
    protected $fillable = [
        'merchant_id', 'name', 'base_price_minor', 'billing_cycle', 'included_units', 'overage_rate_minor', 'is_active',
    ];

    protected $casts = ['is_active' => 'boolean'];

    protected static function booted(): void
    {
        static::saved(fn (Plan $plan) => Cache::forget("plan-pricing:v2:{$plan->id}"));
        static::deleted(fn (Plan $plan) => Cache::forget("plan-pricing:v2:{$plan->id}"));
    }

    /**
     * @return array{name: string, base_price_minor: int, included_units: int, overage_rate_minor: int}
     */
    public static function cachedPricing(int $planId): array
    {
        return Cache::remember("plan-pricing:v2:{$planId}", now()->addMinutes(10), static function () use ($planId): array {
            $plan = static::query()->findOrFail($planId);

            return [
                'name' => $plan->name,
                'base_price_minor' => (int) $plan->base_price_minor,
                'included_units' => (int) $plan->included_units,
                'overage_rate_minor' => (int) $plan->overage_rate_minor,
            ];
        });
    }

    public function merchant(): BelongsTo { return $this->belongsTo(Merchant::class); }
    public function subscriptions(): HasMany { return $this->hasMany(Subscription::class); }
}
