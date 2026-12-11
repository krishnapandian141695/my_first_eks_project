<?php

namespace Tests\Feature;

use App\Models\Merchant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MerchantCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_merchants_can_be_created_read_updated_and_deleted(): void
    {
        $create = $this->postJson('/api/merchants', ['name' => 'Acme Corp']);
        $create->assertCreated()->assertJsonPath('name', 'Acme Corp');
        $merchantId = $create->json('id');

        $this->getJson('/api/merchants')->assertOk()->assertJsonPath('data.0.id', $merchantId);
        $this->getJson("/api/merchants/{$merchantId}")->assertOk()->assertJsonPath('name', 'Acme Corp');
        $this->patchJson("/api/merchants/{$merchantId}", ['name' => 'Acme Updated'])
            ->assertOk()
            ->assertJsonPath('name', 'Acme Updated');
        $this->deleteJson("/api/merchants/{$merchantId}")->assertNoContent();

        $this->assertDatabaseHas('merchants', [
            'id' => $merchantId,
        ]);
        $this->assertNotNull(Merchant::withTrashed()->find($merchantId)?->deleted_at);
        $this->assertNull(Merchant::find($merchantId));
    }
}
