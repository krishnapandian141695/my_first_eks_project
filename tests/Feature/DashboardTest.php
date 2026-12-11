<?php

namespace Tests\Feature;

use App\Models\Merchant;
use Database\Seeders\MerchantDashboardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeded_dashboard_data_is_populated_and_scoped_to_its_merchant(): void
    {
        $this->seed();

        $acme = Merchant::where('name', 'Acme Commerce')->firstOrFail();
        $this->get('/')
            ->assertOk()
            ->assertSee('data-merchant-id="'.$acme->id.'"', false);

        Cache::put('plan:'.$acme->plans()->value('id'), new \stdClass());

        $acmeResponse = $this->getJson("/api/merchants/{$acme->id}/dashboard")
            ->assertOk()
            ->assertJsonPath('merchant_name', 'Acme Commerce')
            ->assertJsonPath('customer_count', 3)
            ->assertJsonPath('current_month_usage_units', 3500)
            ->assertJsonPath('projected_overage_revenue_minor', fn ($value) => $value > 0)
            ->assertJsonPath('top_customers_by_usage.0.name', 'Northwind Market')
            ->assertJsonPath('churn_risk_customers.0.name', 'Bluebird Retail')
            ->assertJsonCount(30, 'daily_usage');

        $this->assertGreaterThan(
            0,
            collect($acmeResponse->json('daily_usage'))->sum('units'),
        );
        $acmeNames = collect($acmeResponse->json('top_customers_by_usage'))->pluck('name');
        $this->assertNotContains('Juniper Supply', $acmeNames);

        $northstar = Merchant::where('name', 'Northstar Market')->firstOrFail();
        $this->getJson("/api/merchants/{$northstar->id}/dashboard")
            ->assertOk()
            ->assertJsonPath('merchant_name', 'Northstar Market')
            ->assertJsonPath('top_customers_by_usage.0.name', 'Juniper Supply')
            ->assertJsonPath('churn_risk_customers.0.name', 'Maple Street Shop');
    }

    public function test_dashboard_seeder_can_be_run_more_than_once_without_duplicates(): void
    {
        $this->seed(MerchantDashboardSeeder::class);
        $initialEventCount = \App\Models\UsageEvent::count();

        $this->seed(MerchantDashboardSeeder::class);

        $this->assertSame(2, Merchant::count());
        $this->assertSame(6, \App\Models\Customer::count());
        $this->assertSame($initialEventCount, \App\Models\UsageEvent::count());
    }
}
