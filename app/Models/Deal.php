<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Deal extends Model
{
    use HasFactory, SoftDeletes, BelongsToTenant, Auditable;

    protected $fillable = [
        'company_id',
        'property_id',
        'lead_id',
        'agent_id',
        'approved_by_user_id',
        'deal_code',
        'title',
        'deal_value',
        'booking_amount',
        'commission_pool',
        'currency',
        'buyer_name',
        'buyer_phone',
        'buyer_cnic',
        'seller_name',
        'seller_phone',
        'seller_cnic',
        'status',
        'closing_date',
        'notes',
    ];

    protected $casts = [
        'deal_value' => 'decimal:2',
        'booking_amount' => 'decimal:2',
        'commission_pool' => 'decimal:2',
        'closing_date' => 'date',
    ];

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'agent_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by_user_id');
    }

    public function installments(): HasMany
    {
        return $this->hasMany(DealInstallment::class)->orderBy('due_date');
    }

    public function commissions(): HasMany
    {
        return $this->hasMany(Commission::class);
    }
}

