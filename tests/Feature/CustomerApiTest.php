<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CustomerApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_unauthenticated_user_cannot_access_customers(): void
    {
        $response = $this->getJson('/api/customers');

        $response->assertStatus(401);
    }

    public function test_authenticated_user_can_list_customers(): void
    {
        Sanctum::actingAs($this->user);

        Customer::create([
            'company_name' => 'Test Company',
            'org_number' => '556123-4567',
            'contact_person' => 'Test Person',
            'email' => 'test@company.com',
        ]);

        $response = $this->getJson('/api/customers');

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'data' => [
                         '*' => [
                             'id',
                             'company_name',
                             'org_number',
                             'contact_person',
                             'email',
                         ],
                     ],
                 ]);
    }

    public function test_authenticated_user_can_create_customer(): void
    {
        Sanctum::actingAs($this->user);

        $customerData = [
            'company_name' => 'New Company AB',
            'org_number' => '556987-6543',
            'contact_person' => 'John Doe',
            'email' => 'john@newcompany.com',
            'phone' => '070-123 45 67',
            'address' => 'Storgatan 1, Stockholm',
        ];

        $response = $this->postJson('/api/customers', $customerData);

        $response->assertStatus(201)
                 ->assertJsonFragment(['company_name' => 'New Company AB']);

        $this->assertDatabaseHas('customers', [
            'org_number' => '556987-6543',
        ]);
    }

    public function test_create_customer_validates_required_fields(): void
    {
        Sanctum::actingAs($this->user);

        $response = $this->postJson('/api/customers', []);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['company_name', 'org_number', 'contact_person', 'email']);
    }

    public function test_create_customer_validates_unique_org_number(): void
    {
        Sanctum::actingAs($this->user);

        Customer::create([
            'company_name' => 'Existing Company',
            'org_number' => '556111-2222',
            'contact_person' => 'Test',
            'email' => 'test@existing.com',
        ]);

        $response = $this->postJson('/api/customers', [
            'company_name' => 'New Company',
            'org_number' => '556111-2222',
            'contact_person' => 'Test',
            'email' => 'test@new.com',
        ]);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['org_number']);
    }

    public function test_authenticated_user_can_view_customer(): void
    {
        Sanctum::actingAs($this->user);

        $customer = Customer::create([
            'company_name' => 'View Test Company',
            'org_number' => '556333-4444',
            'contact_person' => 'View Test',
            'email' => 'view@test.com',
        ]);

        $response = $this->getJson("/api/customers/{$customer->id}");

        $response->assertStatus(200)
                 ->assertJsonFragment(['company_name' => 'View Test Company']);
    }

    public function test_authenticated_user_can_update_customer(): void
    {
        Sanctum::actingAs($this->user);

        $customer = Customer::create([
            'company_name' => 'Original Name',
            'org_number' => '556555-6666',
            'contact_person' => 'Test',
            'email' => 'test@original.com',
        ]);

        $response = $this->putJson("/api/customers/{$customer->id}", [
            'company_name' => 'Updated Name',
        ]);

        $response->assertStatus(200)
                 ->assertJsonFragment(['company_name' => 'Updated Name']);

        $this->assertDatabaseHas('customers', [
            'id' => $customer->id,
            'company_name' => 'Updated Name',
        ]);
    }

    public function test_authenticated_user_can_delete_customer(): void
    {
        Sanctum::actingAs($this->user);

        $customer = Customer::create([
            'company_name' => 'Delete Test',
            'org_number' => '556777-8888',
            'contact_person' => 'Delete',
            'email' => 'delete@test.com',
        ]);

        $response = $this->deleteJson("/api/customers/{$customer->id}");

        $response->assertStatus(200);

        $this->assertDatabaseMissing('customers', [
            'id' => $customer->id,
        ]);
    }
}
