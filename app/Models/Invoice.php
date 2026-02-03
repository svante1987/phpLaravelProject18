<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

enum InvoiceStatus: string
{
    case Draft = 'draft';
    case Sent = 'sent';
    case Paid = 'paid';
    case Overdue = 'overdue';
}

class Invoice extends Model
{
    protected $fillable = [
        'customer_id',
        'contract_id',
        'invoice_number',
        'issue_date',
        'due_date',
        'status',
        'total_amount',
    ];

    protected $attributes = [
        'status' => 'draft',
        'total_amount' => 0,
    ];

    protected $casts = [
        'issue_date' => 'date',
        'due_date' => 'date',
        'total_amount' => 'decimal:2',
        'status' => InvoiceStatus::class,
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function calculateTotal(): void
    {
        $this->total_amount = $this->items()->sum('total');
        $this->save();
    }
}
