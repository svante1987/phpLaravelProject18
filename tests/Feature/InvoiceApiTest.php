<?php

namespace Tests\Feature;

use App\Models\Contract;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class InvoiceApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Customer $customer;
    private Contract $contract;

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
        $this->contract = Contract::create([
            'customer_id' => $this->customer->id,
            'title' => 'Test Contract',
            'monthly_amount' => 10000,
            'start_date' => now(),
            'status' => 'active',
        ]);
    }

    public function test_unauthenticated_user_cannot_access_invoices(): void
    {
        $response = $this->getJson('/api/invoices');

        $response->assertStatus(401);
    }

    public function test_authenticated_user_can_list_invoices(): void
    {
        Sanctum::actingAs($this->user);

        Invoice::create([
            'customer_id' => $this->customer->id,
            'invoice_number' => 'INV-001',
            'issue_date' => now(),
            'due_date' => now()->addDays(30),
            'status' => 'draft',
        ]);

        $response = $this->getJson('/api/invoices');

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'data' => [
                         '*' => [
                             'id',
                             'customer_id',
                             'invoice_number',
                             'issue_date',
                             'due_date',
                             'status',
                             'total_amount',
                             'customer',
                         ],
                     ],
                 ]);
    }

    public function test_can_filter_invoices_by_customer(): void
    {
        Sanctum::actingAs($this->user);

        $otherCustomer = Customer::create([
            'company_name' => 'Other Company',
            'org_number' => '556999-8888',
            'contact_person' => 'Other Person',
            'email' => 'other@company.com',
        ]);

        Invoice::create([
            'customer_id' => $this->customer->id,
            'invoice_number' => 'INV-001',
            'issue_date' => now(),
            'due_date' => now()->addDays(30),
            'status' => 'draft',
        ]);

        Invoice::create([
            'customer_id' => $otherCustomer->id,
            'invoice_number' => 'INV-002',
            'issue_date' => now(),
            'due_date' => now()->addDays(30),
            'status' => 'draft',
        ]);

        $response = $this->getJson("/api/invoices?customer_id={$this->customer->id}");

        $response->assertStatus(200);
        $this->assertCount(1, $response->json('data'));
    }

    public function test_can_filter_invoices_by_status(): void
    {
        Sanctum::actingAs($this->user);

        Invoice::create([
            'customer_id' => $this->customer->id,
            'invoice_number' => 'INV-001',
            'issue_date' => now(),
            'due_date' => now()->addDays(30),
            'status' => 'draft',
        ]);

        Invoice::create([
            'customer_id' => $this->customer->id,
            'invoice_number' => 'INV-002',
            'issue_date' => now(),
            'due_date' => now()->addDays(30),
            'status' => 'paid',
        ]);

        $response = $this->getJson('/api/invoices?status=draft');

        $response->assertStatus(200);
        $this->assertCount(1, $response->json('data'));
    }

    public function test_authenticated_user_can_create_invoice(): void
    {
        Sanctum::actingAs($this->user);

        $invoiceData = [
            'customer_id' => $this->customer->id,
            'contract_id' => $this->contract->id,
            'invoice_number' => 'INV-NEW-001',
            'issue_date' => '2024-01-15',
            'due_date' => '2024-02-15',
        ];

        $response = $this->postJson('/api/invoices', $invoiceData);

        $response->assertStatus(201)
                 ->assertJsonFragment(['invoice_number' => 'INV-NEW-001']);

        $this->assertDatabaseHas('invoices', [
            'invoice_number' => 'INV-NEW-001',
        ]);
    }

    public function test_authenticated_user_can_create_invoice_with_items(): void
    {
        Sanctum::actingAs($this->user);

        $invoiceData = [
            'customer_id' => $this->customer->id,
            'invoice_number' => 'INV-ITEMS-001',
            'issue_date' => '2024-01-15',
            'due_date' => '2024-02-15',
            'status' => 'draft',
            'items' => [
                [
                    'description' => 'Consulting hours',
                    'quantity' => 10,
                    'unit_price' => 1000,
                ],
                [
                    'description' => 'Hosting',
                    'quantity' => 1,
                    'unit_price' => 500,
                ],
            ],
        ];

        $response = $this->postJson('/api/invoices', $invoiceData);

        $response->assertStatus(201);

        $this->assertDatabaseHas('invoice_items', [
            'description' => 'Consulting hours',
            'quantity' => 10,
        ]);

        $this->assertDatabaseHas('invoice_items', [
            'description' => 'Hosting',
            'quantity' => 1,
        ]);
    }

    public function test_create_invoice_validates_required_fields(): void
    {
        Sanctum::actingAs($this->user);

        $response = $this->postJson('/api/invoices', []);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['customer_id', 'invoice_number', 'issue_date', 'due_date']);
    }

    public function test_create_invoice_validates_unique_invoice_number(): void
    {
        Sanctum::actingAs($this->user);

        Invoice::create([
            'customer_id' => $this->customer->id,
            'invoice_number' => 'INV-EXISTING',
            'issue_date' => now(),
            'due_date' => now()->addDays(30),
            'status' => 'draft',
        ]);

        $response = $this->postJson('/api/invoices', [
            'customer_id' => $this->customer->id,
            'invoice_number' => 'INV-EXISTING',
            'issue_date' => '2024-01-15',
            'due_date' => '2024-02-15',
        ]);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['invoice_number']);
    }

    public function test_create_invoice_validates_due_date_after_issue_date(): void
    {
        Sanctum::actingAs($this->user);

        $response = $this->postJson('/api/invoices', [
            'customer_id' => $this->customer->id,
            'invoice_number' => 'INV-DATE-TEST',
            'issue_date' => '2024-02-15',
            'due_date' => '2024-01-15',
        ]);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['due_date']);
    }

    public function test_authenticated_user_can_view_invoice(): void
    {
        Sanctum::actingAs($this->user);

        $invoice = Invoice::create([
            'customer_id' => $this->customer->id,
            'invoice_number' => 'INV-VIEW-001',
            'issue_date' => now(),
            'due_date' => now()->addDays(30),
            'status' => 'draft',
        ]);

        $response = $this->getJson("/api/invoices/{$invoice->id}");

        $response->assertStatus(200)
                 ->assertJsonFragment(['invoice_number' => 'INV-VIEW-001']);
    }

    public function test_authenticated_user_can_update_invoice(): void
    {
        Sanctum::actingAs($this->user);

        $invoice = Invoice::create([
            'customer_id' => $this->customer->id,
            'invoice_number' => 'INV-UPDATE-001',
            'issue_date' => now(),
            'due_date' => now()->addDays(30),
            'status' => 'draft',
        ]);

        $response = $this->putJson("/api/invoices/{$invoice->id}", [
            'status' => 'paid',
        ]);

        $response->assertStatus(200)
                 ->assertJsonFragment(['status' => 'paid']);

        $this->assertDatabaseHas('invoices', [
            'id' => $invoice->id,
            'status' => 'paid',
        ]);
    }

    public function test_authenticated_user_can_delete_invoice(): void
    {
        Sanctum::actingAs($this->user);

        $invoice = Invoice::create([
            'customer_id' => $this->customer->id,
            'invoice_number' => 'INV-DELETE-001',
            'issue_date' => now(),
            'due_date' => now()->addDays(30),
            'status' => 'draft',
        ]);

        $response = $this->deleteJson("/api/invoices/{$invoice->id}");

        $response->assertStatus(200);

        $this->assertDatabaseMissing('invoices', [
            'id' => $invoice->id,
        ]);
    }

    public function test_can_send_draft_invoice(): void
    {
        Sanctum::actingAs($this->user);
        Queue::fake();

        $invoice = Invoice::create([
            'customer_id' => $this->customer->id,
            'invoice_number' => 'INV-SEND-001',
            'issue_date' => now(),
            'due_date' => now()->addDays(30),
            'status' => 'draft',
        ]);

        $response = $this->postJson("/api/invoices/{$invoice->id}/send");

        $response->assertStatus(200)
                 ->assertJsonFragment(['status' => 'sent']);

        $this->assertDatabaseHas('invoices', [
            'id' => $invoice->id,
            'status' => 'sent',
        ]);
    }

    public function test_cannot_send_already_sent_invoice(): void
    {
        Sanctum::actingAs($this->user);

        $invoice = Invoice::create([
            'customer_id' => $this->customer->id,
            'invoice_number' => 'INV-ALREADY-SENT',
            'issue_date' => now(),
            'due_date' => now()->addDays(30),
            'status' => 'sent',
        ]);

        $response = $this->postJson("/api/invoices/{$invoice->id}/send");

        $response->assertStatus(422)
                 ->assertJson(['message' => 'Only draft invoices can be sent']);
    }

    public function test_invoice_total_is_calculated_from_items(): void
    {
        Sanctum::actingAs($this->user);

        $invoice = Invoice::create([
            'customer_id' => $this->customer->id,
            'invoice_number' => 'INV-CALC-001',
            'issue_date' => now(),
            'due_date' => now()->addDays(30),
        ]);

        InvoiceItem::create([
            'invoice_id' => $invoice->id,
            'description' => 'Item 1',
            'quantity' => 2,
            'unit_price' => 1000,
        ]);

        InvoiceItem::create([
            'invoice_id' => $invoice->id,
            'description' => 'Item 2',
            'quantity' => 1,
            'unit_price' => 500,
        ]);

        $invoice->refresh();

        // 2 * 1000 + 1 * 500 = 2500
        $this->assertEquals('2500.00', $invoice->total_amount);
    }
}
