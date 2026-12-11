<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Merchant;
use App\Models\Plan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResourceCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_plans_customers_and_subscriptions_support_crud(): void
    {
        $merchant = Merchant::create(['name' => 'Acme']);
        $customerResponse = $this->postJson('/api/customers', [
            'merchant_id' => $merchant->id,
            'name' => 'Beta Retail',
        ])->assertCreated();
        $customerId = $customerResponse->json('id');

        $planResponse = $this->postJson('/api/plans', [
            'merchant_id' => $merchant->id,
            'name' => 'Growth',
            'base_price_minor' => 5000,
            'billing_cycle' => 'monthly',
            'included_units' => 250000,
            'overage_rate_minor' => 20,
            'is_active' => true,
        ])->assertCreated();
        $planId = $planResponse->json('id');

        $subscriptionResponse = $this->postJson('/api/subscriptions', [
            'customer_id' => $customerId,
            'plan_id' => $planId,
            'starts_at' => '2026-09-01 00:00:00',
            'status' => 'active',
        ])->assertCreated();
        $subscriptionId = $subscriptionResponse->json('id');

        $this->getJson('/api/customers')->assertOk()->assertJsonPath('data.0.id', $customerId);
        $this->getJson('/api/plans')->assertOk()->assertJsonPath('data.0.id', $planId);
        $this->getJson('/api/subscriptions')->assertOk()->assertJsonPath('data.0.id', $subscriptionId);
        $this->patchJson("/api/customers/{$customerId}", ['name' => 'Beta Updated'])->assertOk();
        $this->patchJson("/api/plans/{$planId}", ['base_price_minor' => 6000])->assertOk();
        $this->patchJson("/api/subscriptions/{$subscriptionId}", ['status' => 'ended'])->assertOk();
        $this->deleteJson("/api/subscriptions/{$subscriptionId}")->assertNoContent();
        $this->deleteJson("/api/customers/{$customerId}")->assertNoContent();
        $this->deleteJson("/api/plans/{$planId}")->assertNoContent();
    }

    public function test_subscription_cannot_cross_merchant_boundaries(): void
    {
        $firstMerchant = Merchant::create(['name' => 'First']);
        $secondMerchant = Merchant::create(['name' => 'Second']);
        $customer = Customer::create(['merchant_id' => $firstMerchant->id, 'name' => 'Customer']);
        $plan = Plan::create([
            'merchant_id' => $secondMerchant->id,
            'name' => 'Plan',
            'base_price_minor' => 100,
            'billing_cycle' => 'monthly',
            'included_units' => 10,
            'overage_rate_minor' => 1,
        ]);

        $this->postJson('/api/subscriptions', [
            'customer_id' => $customer->id,
            'plan_id' => $plan->id,
            'starts_at' => '2026-09-01 00:00:00',
        ])->assertUnprocessable();
    }
}
