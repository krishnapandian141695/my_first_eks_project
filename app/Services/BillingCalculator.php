<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Plan;
use App\Models\Subscription;
use Carbon\CarbonImmutable;

final class BillingCalculator
{
    public function calculate(Customer $customer, CarbonImmutable $cycleStart, CarbonImmutable $cycleEnd): array
    {
        $baseAmount = 0;
        $overageAmount = 0;
        $lineItems = [];
        $cycleDays = max(1, $cycleStart->diffInDays($cycleEnd));

        $subscriptions = $customer->subscriptions()
            ->overlapping($cycleStart, $cycleEnd)
            ->orderBy('starts_at')
            ->get();

        foreach ($subscriptions as $subscription) {
            $segmentStart = CarbonImmutable::parse($subscription->starts_at)->max($cycleStart);
            $segmentEnd = CarbonImmutable::parse($subscription->ends_at ?? $cycleEnd)->min($cycleEnd);
            $segmentDays = max(0, $segmentStart->startOfDay()->diffInDays($segmentEnd->startOfDay()));
            if ($segmentDays === 0) {
                continue;
            }

            $plan = Plan::cachedPricing($subscription->plan_id);
            $segmentUnits = (int) $customer->usageDailyAggregates()
                ->where('subscription_id', $subscription->id)
                ->whereBetween('date', [$segmentStart->toDateString(), $segmentEnd->subDay()->toDateString()])
                ->sum('total_units');
            $includedUnits = (int) round($plan['included_units'] * $segmentDays / $cycleDays);
            $segmentBase = (int) round($plan['base_price_minor'] * $segmentDays / $cycleDays);
            $overageUnits = max(0, $segmentUnits - $includedUnits);
            $segmentOverage = $overageUnits * $plan['overage_rate_minor'];

            $baseAmount += $segmentBase;
            $overageAmount += $segmentOverage;
            $lineItems[] = [
                'description' => sprintf('%s base (%d days)', $plan['name'], $segmentDays),
                'quantity' => $segmentDays,
                'rate_minor' => $plan['base_price_minor'],
                'amount_minor' => $segmentBase,
            ];
            if ($overageUnits > 0) {
                $lineItems[] = [
                    'description' => sprintf('%s usage overage', $plan['name']),
                    'quantity' => $overageUnits,
                    'rate_minor' => $plan['overage_rate_minor'],
                    'amount_minor' => $segmentOverage,
                ];
            }
        }

        return [
            'base_amount_minor' => $baseAmount,
            'overage_amount_minor' => $overageAmount,
            'total_amount_minor' => $baseAmount + $overageAmount,
            'line_items' => $lineItems,
        ];
    }
}
