<?php

namespace App\Actions;;

use App\Jobs\AggregateCustomerUsageDay;
use App\Models\Customer;
use App\Models\UsageEvent;
use Carbon\CarbonInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class RecordUsageResult
{
    public function __construct(
        public readonly UsageEvent $event,
        public readonly bool $wasReplayed,
    ) {}
}

final class RecordUsageEventAction
{
    public function execute(
        int $customerId,
        int $quantity,
        CarbonInterface $occurredAt,
        string $idempotencyKey,
    ): RecordUsageResult {
        $existing = UsageEvent::where('idempotency_key', $idempotencyKey)->first();
        if ($existing) {
            return new RecordUsageResult($existing, true);
        }

        $event = null;
        try {
            DB::transaction(function () use ($customerId, $quantity, $occurredAt, $idempotencyKey, &$event): void {
                $customer = Customer::with(['subscriptions' => fn ($query) => $query
                    ->where('starts_at', '<=', $occurredAt)
                    ->where(fn ($query) => $query->whereNull('ends_at')->orWhere('ends_at', '>', $occurredAt))
                    ->latest('starts_at'),
                ])->findOrFail($customerId);
                $subscription = $customer->subscriptions->first();

                if (! $subscription) {
                    throw new RuntimeException('Customer has no subscription at the event timestamp.');
                }

                $event = UsageEvent::create([
                    'merchant_id' => $customer->merchant_id,
                    'customer_id' => $customer->id,
                    'subscription_id' => $subscription->id,
                    'quantity' => $quantity,
                    'occurred_at' => $occurredAt,
                    'idempotency_key' => $idempotencyKey,
                ]);
            });
        } catch (QueryException $exception) {
            if (! str_contains($exception->getMessage(), 'idempotency_key')) {
                throw $exception;
            }

            $event = UsageEvent::where('idempotency_key', $idempotencyKey)->firstOrFail();
            return new RecordUsageResult($event, true);
        }

        AggregateCustomerUsageDay::dispatch($event->customer_id, $event->occurred_at->toDateString());

        return new RecordUsageResult($event, false);
    }
}
