<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

enum ContractStatus: string
{
    case Active = 'active';
    case Paused = 'paused';
    case Terminated = 'terminated';
}

class Contract extends Model
{
    protected $fillable = [
        'customer_id',
        'title',
        'description',
        'monthly_amount',
        'start_date',
        'end_date',
        'status',
    ];

    protected $casts = [
        'monthly_amount' => 'decimal:2',
        'start_date' => 'date',
        'end_date' => 'date',
        'status' => ContractStatus::class,
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }
}
