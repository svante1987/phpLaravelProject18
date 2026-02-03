<?php

namespace App\Jobs;

use App\Models\Invoice;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class SendInvoiceNotification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;
    public int $backoff = 60;

    public function __construct(
        public Invoice $invoice
    ) {}

    public function handle(): void
    {
        $this->invoice->load('customer');

        Log::info('Sending invoice notification', [
            'invoice_id' => $this->invoice->id,
            'invoice_number' => $this->invoice->invoice_number,
            'customer_email' => $this->invoice->customer->email,
            'total_amount' => $this->invoice->total_amount,
        ]);

        // Simulate sending email notification
        // In production, this would use Mail::to() or a notification
        // Mail::to($this->invoice->customer->email)->send(new InvoiceMail($this->invoice));

        Log::info('Invoice notification sent successfully', [
            'invoice_id' => $this->invoice->id,
        ]);
    }

    public function failed(\Throwable $exception): void
    {
        Log::error('Failed to send invoice notification', [
            'invoice_id' => $this->invoice->id,
            'error' => $exception->getMessage(),
        ]);
    }
}
