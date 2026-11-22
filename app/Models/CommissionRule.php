<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommissionRule extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'name',
        'rule_type',
        'recipient_role',
        'percentage',
        'fixed_amount',
        'property_type',
        'min_deal_value',
        'max_deal_value',
        'is_active',
        'priority',
        'notes',
    ];

    protected $casts = [
        'percentage' => 'decimal:2',
        'fixed_amount' => 'decimal:2',
        'min_deal_value' => 'decimal:2',
        'max_deal_value' => 'decimal:2',
        'is_active' => 'boolean',
        'priority' => 'integer',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeForDeal(Builder $query, Deal $deal): Builder
    {
        return $query->active()
            ->where(function ($q) use ($deal) {
                $q->whereNull('min_deal_value')->orWhere('min_deal_value', '<=', $deal->deal_value);
            })
            ->where(function ($q) use ($deal) {
                $q->whereNull('max_deal_value')->orWhere('max_deal_value', '>=', $deal->deal_value);
            })
            ->where(function ($q) use ($deal) {
                if ($deal->property && $deal->property->property_type) {
                    $q->whereNull('property_type')->orWhere('property_type', $deal->property->property_type);
                } else {
                    $q->whereNull('property_type');
                }
            })
            ->orderBy('priority', 'desc');
    }
}

