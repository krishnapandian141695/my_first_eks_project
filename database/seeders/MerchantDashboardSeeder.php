<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Merchant;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\UsageDailyAggregate;
use App\Models\UsageEvent;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

class MerchantDashboardSeeder extends Seeder
{
    public function run(): void
    {
        $now = CarbonImmutable::now();
        $merchants = [
            [
                'name' => 'Acme Commerce',
                'key' => 'acme',
                'customers' => [
                    ['name' => 'Northwind Market', 'key' => 'northwind', 'previous' => 1200, 'current' => 2100],
                    ['name' => 'Bluebird Retail', 'key' => 'bluebird', 'previous' => 1800, 'current' => 400],
                    ['name' => 'Cedar Goods', 'key' => 'cedar', 'previous' => 800, 'current' => 1000],
                ],
            ],
            [
                'name' => 'Northstar Market',
                'key' => 'northstar',
                'customers' => [
                    ['name' => 'Juniper Supply', 'key' => 'juniper', 'previous' => 950, 'current' => 1450],
                    ['name' => 'Maple Street Shop', 'key' => 'maple', 'previous' => 1600, 'current' => 500],
                    ['name' => 'Harbor Outfitters', 'key' => 'harbor', 'previous' => 700, 'current' => 850],
                ],
            ],
        ];

        foreach ($merchants as $merchantData) {
            $merchant = Merchant::firstOrCreate(['name' => $merchantData['name']]);
            $plan = Plan::updateOrCreate(
                ['merchant_id' => $merchant->id, 'name' => 'Growth'],
                [
                    'base_price_minor' => 5000,
                    'billing_cycle' => 'monthly',
                    'included_units' => 1000,
                    'overage_rate_minor' => 15,
                    'is_active' => true,
                ],
            );

            foreach ($merchantData['customers'] as $customerData) {
                $customer = Customer::firstOrCreate([
                    'merchant_id' => $merchant->id,
                    'name' => $customerData['name'],
                ]);
                $subscription = Subscription::updateOrCreate(
                    [
                        'customer_id' => $customer->id,
                        'plan_id' => $plan->id,
                        'starts_at' => '2020-01-01 00:00:00',
                    ],
                    ['ends_at' => null, 'status' => 'active'],
                );

                foreach ([
                    [$now->startOfMonth()->subMonth(), $customerData['previous']],
                    [$now->startOfMonth(), $customerData['current']],
                ] as [$monthStart, $monthlyUnits]) {
                    $monthEnd = $monthStart->endOfMonth();
                    $lastEventDay = $monthStart->isSameMonth($now) ? $now->day : $monthEnd->day;
                    $eventDays = [
                        min(5, $lastEventDay),
                        min(12, $lastEventDay),
                        $lastEventDay,
                    ];
                    $quantities = [
                        (int) floor($monthlyUnits * 0.25),
                        (int) floor($monthlyUnits * 0.35),
                    ];
                    $quantities[] = $monthlyUnits - array_sum($quantities);
                    $dailyTotals = [];

                    foreach ($eventDays as $index => $day) {
                        $occurredAt = $monthStart->setDay($day)->setTime(8, 0);
                        $key = sprintf(
                            'dashboard-demo-%s-%s-%s-%d',
                            $merchantData['key'],
                            $customerData['key'],
                            $monthStart->format('Y-m'),
                            $index,
                        );
                        $quantity = $quantities[$index];

                        UsageEvent::updateOrCreate(
                            ['idempotency_key' => $key],
                            [
                                'merchant_id' => $merchant->id,
                                'customer_id' => $customer->id,
                                'subscription_id' => $subscription->id,
                                'quantity' => $quantity,
                                'occurred_at' => $occurredAt,
                            ],
                        );
                        $dailyTotals[$occurredAt->toDateString()] = ($dailyTotals[$occurredAt->toDateString()] ?? 0) + $quantity;
                    }

                    foreach ($dailyTotals as $date => $totalUnits) {
                        $aggregate = UsageDailyAggregate::query()
                            ->where('customer_id', $customer->id)
                            ->where('subscription_id', $subscription->id)
                            ->whereDate('date', $date)
                            ->first();

                        if ($aggregate) {
                            $aggregate->update(['total_units' => $totalUnits]);
                        } else {
                            UsageDailyAggregate::create([
                                'customer_id' => $customer->id,
                                'subscription_id' => $subscription->id,
                                'date' => $date,
                                'total_units' => $totalUnits,
                            ]);
                        }
                    }
                }
            }
        }
    }
}
