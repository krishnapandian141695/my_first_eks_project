<?php

namespace App\Jobs;

use App\Models\UsageDailyAggregate;
use App\Models\UsageEvent;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

class AggregateCustomerUsageDay implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $customerId, public string $date) {}

    public function handle(): void
    {
        $totals = [];
        UsageEvent::query()
            ->where('customer_id', $this->customerId)
            ->whereDate('occurred_at', $this->date)
            ->select(['id', 'subscription_id', 'quantity'])
            ->chunkById(1000, function ($events) use (&$totals): void {
                foreach ($events as $event) {
                    $totals[$event->subscription_id] = ($totals[$event->subscription_id] ?? 0) + $event->quantity;
                }
            });

        DB::transaction(function () use ($totals): void {
            foreach ($totals as $subscriptionId => $totalUnits) {
                UsageDailyAggregate::updateOrCreate(
                    [
                        'customer_id' => $this->customerId,
                        'subscription_id' => $subscriptionId,
                        'date' => $this->date,
                    ],
                    ['total_units' => $totalUnits],
                );
            }
        });
    }
}
