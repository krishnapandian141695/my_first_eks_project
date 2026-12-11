<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Merchant;
use App\Models\Plan;
use App\Models\UsageEvent;
use Carbon\CarbonImmutable;

class DashboardController extends Controller
{
    public function show(Merchant $merchant)
    {
        $monthStart = CarbonImmutable::now()->startOfMonth();
        $nextMonth = $monthStart->addMonth();
        $previousMonth = $monthStart->subMonth();
        $customers = $merchant->customers()->get()->keyBy('id');

        $currentMonthEvents = UsageEvent::query()
            ->where('merchant_id', $merchant->id)
            ->where('occurred_at', '>=', $monthStart)
            ->where('occurred_at', '<', $nextMonth);
        $currentMonthUsage = (int) (clone $currentMonthEvents)->sum('quantity');
        $currentUsage = (clone $currentMonthEvents)
            ->selectRaw('customer_id, SUM(quantity) as units')
            ->groupBy('customer_id')
            ->orderByDesc('units')
            ->limit(5)
            ->get()
            ->map(fn ($row) => [
                'customer_id' => $row->customer_id,
                'name' => $customers->get($row->customer_id)?->name,
                'units' => (int) $row->units,
            ])
            ->values();

        $today = CarbonImmutable::now()->startOfDay();
        $trendStart = $today->subDays(29);
        $dailyTotals = UsageEvent::query()
            ->where('merchant_id', $merchant->id)
            ->where('occurred_at', '>=', $trendStart)
            ->where('occurred_at', '<', $today->addDay())
            ->selectRaw('DATE(occurred_at) as date, SUM(quantity) as units')
            ->groupByRaw('DATE(occurred_at)')
            ->pluck('units', 'date');
        $dailyUsage = collect(range(0, 29))
            ->map(function (int $offset) use ($trendStart, $dailyTotals): array {
                $date = $trendStart->addDays($offset)->toDateString();
                return ['date' => $date, 'units' => (int) ($dailyTotals[$date] ?? 0)];
            });

        $projectedOverageRevenue = 0;
        foreach ($customers as $customer) {
            $now = CarbonImmutable::now();
            $subscription = $customer->subscriptions()
                ->where('starts_at', '<=', $now)
                ->where(fn ($query) => $query->whereNull('ends_at')->orWhere('ends_at', '>', $now))
                ->latest('starts_at')
                ->first();
            if (! $subscription) {
                continue;
            }

            $plan = Plan::cachedPricing($subscription->plan_id);
            $cycleStart = CarbonImmutable::parse($subscription->starts_at)->startOfDay();
            while ($cycleStart->addMonth() <= $now) {
                $cycleStart = $cycleStart->addMonth();
            }
            $cycleEnd = $cycleStart->addMonth();
            $units = (int) UsageEvent::query()
                ->where('customer_id', $customer->id)
                ->where('subscription_id', $subscription->id)
                ->where('occurred_at', '>=', $cycleStart)
                ->where('occurred_at', '<', $now)
                ->sum('quantity');
            $elapsedDays = max(1, $cycleStart->diffInDays($now));
            $projectedUnits = (int) ceil($units * $cycleStart->diffInDays($cycleEnd) / $elapsedDays);
            $projectedOverageRevenue += max(0, $projectedUnits - $plan['included_units']) * $plan['overage_rate_minor'];
        }

        $current = UsageEvent::query()
            ->where('merchant_id', $merchant->id)
            ->where('occurred_at', '>=', $monthStart)
            ->where('occurred_at', '<', $nextMonth)
            ->selectRaw('customer_id, SUM(quantity) as units')
            ->groupBy('customer_id')
            ->pluck('units', 'customer_id');
        $previous = UsageEvent::query()
            ->where('merchant_id', $merchant->id)
            ->where('occurred_at', '>=', $previousMonth)
            ->where('occurred_at', '<', $monthStart)
            ->selectRaw('customer_id, SUM(quantity) as units')
            ->groupBy('customer_id')
            ->pluck('units', 'customer_id');

        $churnRisk = $customers->filter(function ($customer) use ($current, $previous): bool {
            $oldUnits = (int) ($previous[$customer->id] ?? 0);
            $newUnits = (int) ($current[$customer->id] ?? 0);
            return $oldUnits > 0 && $newUnits < $oldUnits * 0.5;
        })->map(fn ($customer) => [
            'customer_id' => $customer->id,
            'name' => $customer->name,
            'previous_month_units' => (int) $previous[$customer->id],
            'current_month_units' => (int) ($current[$customer->id] ?? 0),
        ])->values();

        return response()->json([
            'merchant_name' => $merchant->name,
            'customer_count' => $customers->count(),
            'current_month_usage_units' => $currentMonthUsage,
            'top_customers_by_usage' => $currentUsage,
            'daily_usage' => $dailyUsage,
            'projected_overage_revenue_minor' => $projectedOverageRevenue,
            'churn_risk_customers' => $churnRisk,
        ]);
    }
}
