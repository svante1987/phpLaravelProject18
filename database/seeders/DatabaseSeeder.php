<?php

namespace Database\Seeders;

use App\Models\Contract;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Create admin user
        User::create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
        ]);

        // Create regular user
        User::create([
            'name' => 'Test User',
            'email' => 'user@example.com',
            'password' => Hash::make('password'),
            'role' => 'user',
        ]);

        // Create sample customers
        $customers = [
            [
                'company_name' => 'Acme AB',
                'org_number' => '556123-4567',
                'contact_person' => 'Anna Andersson',
                'email' => 'anna@acme.se',
                'phone' => '070-123 45 67',
                'address' => 'Storgatan 1, 111 22 Stockholm',
            ],
            [
                'company_name' => 'Tech Solutions AB',
                'org_number' => '556789-0123',
                'contact_person' => 'Erik Eriksson',
                'email' => 'erik@techsolutions.se',
                'phone' => '070-234 56 78',
                'address' => 'Teknikvägen 5, 412 63 Göteborg',
            ],
            [
                'company_name' => 'Nordic Digital AB',
                'org_number' => '556456-7890',
                'contact_person' => 'Maria Månsson',
                'email' => 'maria@nordicdigital.se',
                'phone' => '070-345 67 89',
                'address' => 'Digitalstråket 10, 211 19 Malmö',
            ],
        ];

        foreach ($customers as $customerData) {
            $customer = Customer::create($customerData);

            // Create contracts for each customer
            $contract = Contract::create([
                'customer_id' => $customer->id,
                'title' => 'Månadsavtal Webbutveckling',
                'description' => 'Löpande underhåll och utveckling av webbplats',
                'monthly_amount' => rand(5000, 25000),
                'start_date' => now()->subMonths(rand(1, 12)),
                'end_date' => now()->addMonths(rand(6, 24)),
                'status' => 'active',
            ]);

            // Create invoices
            $invoice = Invoice::create([
                'customer_id' => $customer->id,
                'contract_id' => $contract->id,
                'invoice_number' => 'INV-' . date('Y') . '-' . str_pad($customer->id, 4, '0', STR_PAD_LEFT),
                'issue_date' => now(),
                'due_date' => now()->addDays(30),
                'status' => 'draft',
                'total_amount' => 0,
            ]);

            // Add invoice items
            InvoiceItem::create([
                'invoice_id' => $invoice->id,
                'description' => 'Webbutveckling - ' . now()->format('F Y'),
                'quantity' => rand(10, 40),
                'unit_price' => 950,
            ]);

            InvoiceItem::create([
                'invoice_id' => $invoice->id,
                'description' => 'Hosting och support',
                'quantity' => 1,
                'unit_price' => 1500,
            ]);
        }
    }
}
