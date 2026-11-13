<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DealInstallment extends Model
{
    protected $fillable = [
        'deal_id',
        'title',
        'amount',
        'due_date',
        'paid_date',
        'status',
        'payment_method',
        'receipt_reference',
        'notes',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'due_date' => 'date',
        'paid_date' => 'date',
    ];

    public function deal(): BelongsTo
    {
        return $this->belongsTo(Deal::class);
    }
}

