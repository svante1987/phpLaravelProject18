<?php

namespace Tests\Feature;

use App\Models\Contract;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ContractApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->customer = Customer::create([
            'company_name' => 'Test Company',
            'org_number' => '556123-4567',
            'contact_person' => 'Test Person',
            'email' => 'test@company.com',
        ]);
    }

    public function test_unauthenticated_user_cannot_access_contracts(): void
    {
        $response = $this->getJson('/api/contracts');

        $response->assertStatus(401);
    }

    public function test_authenticated_user_can_list_contracts(): void
    {
        Sanctum::actingAs($this->user);

        Contract::create([
            'customer_id' => $this->customer->id,
            'title' => 'Test Contract',
            'monthly_amount' => 10000,
            'start_date' => now(),
            'status' => 'active',
        ]);

        $response = $this->getJson('/api/contracts');

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'data' => [
                         '*' => [
                             'id',
                             'customer_id',
                             'title',
                             'monthly_amount',
                             'start_date',
                             'status',
                             'customer',
                         ],
                     ],
                 ]);
    }

    public function test_can_filter_contracts_by_customer(): void
    {
        Sanctum::actingAs($this->user);

        $otherCustomer = Customer::create([
            'company_name' => 'Other Company',
            'org_number' => '556999-8888',
            'contact_person' => 'Other Person',
            'email' => 'other@company.com',
        ]);

        Contract::create([
            'customer_id' => $this->customer->id,
            'title' => 'Contract 1',
            'monthly_amount' => 10000,
            'start_date' => now(),
            'status' => 'active',
        ]);

        Contract::create([
            'customer_id' => $otherCustomer->id,
            'title' => 'Contract 2',
            'monthly_amount' => 20000,
            'start_date' => now(),
            'status' => 'active',
        ]);

        $response = $this->getJson("/api/contracts?customer_id={$this->customer->id}");

        $response->assertStatus(200);
        $this->assertCount(1, $response->json('data'));
    }

    public function test_can_filter_contracts_by_status(): void
    {
        Sanctum::actingAs($this->user);

        Contract::create([
            'customer_id' => $this->customer->id,
            'title' => 'Active Contract',
            'monthly_amount' => 10000,
            'start_date' => now(),
            'status' => 'active',
        ]);

        Contract::create([
            'customer_id' => $this->customer->id,
            'title' => 'Paused Contract',
            'monthly_amount' => 15000,
            'start_date' => now(),
            'status' => 'paused',
        ]);

        $response = $this->getJson('/api/contracts?status=active');

        $response->assertStatus(200);
        $this->assertCount(1, $response->json('data'));
        $this->assertEquals('Active Contract', $response->json('data.0.title'));
    }

    public function test_authenticated_user_can_create_contract(): void
    {
        Sanctum::actingAs($this->user);

        $contractData = [
            'customer_id' => $this->customer->id,
            'title' => 'New Contract',
            'description' => 'Contract description',
            'monthly_amount' => 15000,
            'start_date' => '2024-01-01',
            'end_date' => '2024-12-31',
            'status' => 'active',
        ];

        $response = $this->postJson('/api/contracts', $contractData);

        $response->assertStatus(201)
                 ->assertJsonFragment(['title' => 'New Contract']);

        $this->assertDatabaseHas('contracts', [
            'title' => 'New Contract',
            'customer_id' => $this->customer->id,
        ]);
    }

    public function test_create_contract_validates_required_fields(): void
    {
        Sanctum::actingAs($this->user);

        $response = $this->postJson('/api/contracts', []);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['customer_id', 'title', 'monthly_amount', 'start_date']);
    }

    public function test_create_contract_validates_customer_exists(): void
    {
        Sanctum::actingAs($this->user);

        $response = $this->postJson('/api/contracts', [
            'customer_id' => 99999,
            'title' => 'Test',
            'monthly_amount' => 10000,
            'start_date' => '2024-01-01',
        ]);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['customer_id']);
    }

    public function test_create_contract_validates_end_date_after_start_date(): void
    {
        Sanctum::actingAs($this->user);

        $response = $this->postJson('/api/contracts', [
            'customer_id' => $this->customer->id,
            'title' => 'Test',
            'monthly_amount' => 10000,
            'start_date' => '2024-06-01',
            'end_date' => '2024-01-01',
        ]);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['end_date']);
    }

    public function test_authenticated_user_can_view_contract(): void
    {
        Sanctum::actingAs($this->user);

        $contract = Contract::create([
            'customer_id' => $this->customer->id,
            'title' => 'View Test Contract',
            'monthly_amount' => 10000,
            'start_date' => now(),
            'status' => 'active',
        ]);

        $response = $this->getJson("/api/contracts/{$contract->id}");

        $response->assertStatus(200)
                 ->assertJsonFragment(['title' => 'View Test Contract']);
    }

    public function test_authenticated_user_can_update_contract(): void
    {
        Sanctum::actingAs($this->user);

        $contract = Contract::create([
            'customer_id' => $this->customer->id,
            'title' => 'Original Title',
            'monthly_amount' => 10000,
            'start_date' => now(),
            'status' => 'active',
        ]);

        $response = $this->putJson("/api/contracts/{$contract->id}", [
            'title' => 'Updated Title',
            'status' => 'paused',
        ]);

        $response->assertStatus(200)
                 ->assertJsonFragment(['title' => 'Updated Title'])
                 ->assertJsonFragment(['status' => 'paused']);

        $this->assertDatabaseHas('contracts', [
            'id' => $contract->id,
            'title' => 'Updated Title',
            'status' => 'paused',
        ]);
    }

    public function test_authenticated_user_can_delete_contract(): void
    {
        Sanctum::actingAs($this->user);

        $contract = Contract::create([
            'customer_id' => $this->customer->id,
            'title' => 'Delete Test',
            'monthly_amount' => 10000,
            'start_date' => now(),
            'status' => 'active',
        ]);

        $response = $this->deleteJson("/api/contracts/{$contract->id}");

        $response->assertStatus(200);

        $this->assertDatabaseMissing('contracts', [
            'id' => $contract->id,
        ]);
    }
}
