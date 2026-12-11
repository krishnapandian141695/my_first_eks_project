<?php

namespace Tests\Feature;

use App\Jobs\AggregateCustomerUsageDay;
use App\Models\Customer;
use App\Models\Merchant;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\UsageDailyAggregate;
use App\Models\UsageEvent;
use App\Services\BillingCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BillingTest extends TestCase
{
    use RefreshDatabase;

    public function test_usage_is_idempotent_and_aggregated_by_subscription_segment(): void
    {
        [$merchant, $customer, $oldPlan, $newPlan] = $this->customerWithPlanChange();

        $payload = [
            'customer_id' => $customer->id,
            'quantity' => 60,
            'occurred_at' => '2026-04-10 12:00:00',
        ];
        $this->postJson('/api/usage', $payload, ['Idempotency-Key' => 'event-1'])->assertCreated();
        $this->postJson('/api/usage', $payload, ['Idempotency-Key' => 'event-1'])->assertOk();

        $this->postJson('/api/usage', [
            ...$payload,
            'quantity' => 250,
            'occurred_at' => '2026-04-20 12:00:00',
        ], ['Idempotency-Key' => 'event-2'])->assertCreated();

        $this->assertSame(2, UsageEvent::count());
        $this->assertSame(60, (int) UsageDailyAggregate::where('subscription_id', $oldPlan->subscriptions()->first()->id)->value('total_units'));
        $this->assertSame(250, (int) UsageDailyAggregate::where('subscription_id', $newPlan->subscriptions()->first()->id)->value('total_units'));
    }

    public function test_billing_prorates_base_and_allowance_for_a_mid_cycle_plan_change(): void
    {
        [, $customer, $oldPlan, $newPlan] = $this->customerWithPlanChange();
        $oldSubscription = $oldPlan->subscriptions()->first();
        $newSubscription = $newPlan->subscriptions()->first();

        UsageDailyAggregate::create([
            'customer_id' => $customer->id,
            'subscription_id' => $oldSubscription->id,
            'date' => '2026-04-10',
            'total_units' => 60,
        ]);
        UsageDailyAggregate::create([
            'customer_id' => $customer->id,
            'subscription_id' => $newSubscription->id,
            'date' => '2026-04-20',
            'total_units' => 250,
        ]);

        $result = app(BillingCalculator::class)->calculate(
            $customer,
            CarbonImmutable::parse('2026-04-01'),
            CarbonImmutable::parse('2026-05-01'),
        );

        $this->assertSame(4500, $result['base_amount_minor']);
        $this->assertSame(4700, $result['overage_amount_minor']);
        $this->assertSame(9200, $result['total_amount_minor']);
    }

    private function customerWithPlanChange(): array
    {
        $merchant = Merchant::create(['name' => 'Acme']);
        $customer = Customer::create(['merchant_id' => $merchant->id, 'name' => 'Jane']);
        $oldPlan = Plan::create([
            'merchant_id' => $merchant->id,
            'name' => 'Starter',
            'base_price_minor' => 3000,
            'billing_cycle' => 'monthly',
            'included_units' => 100,
            'overage_rate_minor' => 20,
            'is_active' => true,
        ]);
        $newPlan = Plan::create([
            'merchant_id' => $merchant->id,
            'name' => 'Growth',
            'base_price_minor' => 6000,
            'billing_cycle' => 'monthly',
            'included_units' => 200,
            'overage_rate_minor' => 30,
            'is_active' => true,
        ]);
        Subscription::create([
            'customer_id' => $customer->id,
            'plan_id' => $oldPlan->id,
            'starts_at' => '2026-04-01 00:00:00',
            'ends_at' => '2026-04-16 00:00:00',
            'status' => 'ended',
        ]);
        Subscription::create([
            'customer_id' => $customer->id,
            'plan_id' => $newPlan->id,
            'starts_at' => '2026-04-16 00:00:00',
            'status' => 'active',
        ]);

        return [$merchant, $customer, $oldPlan, $newPlan];
    }
}
