<?php

namespace App\Models;

use App\Enums\LeadStatus;
use App\Traits\Auditable;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Lead extends Model
{
    use HasFactory, SoftDeletes, BelongsToTenant, Auditable;

    protected $fillable = [
        'lead_code',
        'company_id',
        'pipeline_stage_id',
        'assigned_user_id',
        'assigned_by_user_id',
        'creator_user_id',
        'property_id',
        'inventory_property_id',
        'inventory_source_ref',
        'preferred_location_id',
        'customer_name',
        'phone',
        'whatsapp',
        'email',
        'budget',
        'budget_min',
        'budget_max',
        'purpose',
        'preferred_city',
        'preferred_society',
        'preferred_property_type',
        'preferred_size',
        'source',
        'status',
        'assignment_status',
        'priority',
        'assigned_at',
        'first_response_at',
        'sla_expires_at',
        'last_followup_at',
        'next_followup_at',
        'is_disputed',
        'dispute_reason',
        'notes',
        'additional_requirements',
    ];

    protected $casts = [
        'status' => LeadStatus::class,
        'budget' => 'decimal:2',
        'budget_min' => 'decimal:2',
        'budget_max' => 'decimal:2',
        'assigned_at' => 'datetime',
        'first_response_at' => 'datetime',
        'sla_expires_at' => 'datetime',
        'last_followup_at' => 'datetime',
        'next_followup_at' => 'datetime',
        'is_disputed' => 'boolean',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (Lead $lead) {
            if (empty($lead->lead_code)) {
                $lead->lead_code = 'PC-LD-' . mt_rand(10000, 99999);
            }
        });
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function pipelineStage(): BelongsTo
    {
        return $this->belongsTo(PipelineStage::class);
    }

    public function assignedAgent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by_user_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_user_id');
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function inventoryProperty(): BelongsTo
    {
        return $this->belongsTo(InventoryProperty::class);
    }

    public function preferredLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'preferred_location_id');
    }

    public function assignmentHistories(): HasMany
    {
        return $this->hasMany(LeadAssignmentHistory::class)->latest();
    }

    public function assignmentHistory(): HasMany
    {
        return $this->hasMany(LeadAssignmentHistory::class)->latest();
    }

    public function deals(): HasMany
    {
        return $this->hasMany(Deal::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(LeadActivity::class)->latest();
    }

    public function disputes(): HasMany
    {
        return $this->hasMany(LeadDispute::class);
    }
}
