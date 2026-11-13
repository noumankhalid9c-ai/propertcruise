<?php

namespace App\Models;

use App\Enums\LeadStatus;
use App\Traits\Auditable;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Lead extends Model
{
    use HasFactory, SoftDeletes, BelongsToTenant, Auditable;

    protected $fillable = [
        'company_id',
        'pipeline_stage_id',
        'assigned_user_id',
        'creator_user_id',
        'property_id',
        'preferred_location_id',
        'customer_name',
        'phone',
        'whatsapp',
        'email',
        'budget_min',
        'budget_max',
        'preferred_property_type',
        'preferred_size',
        'source',
        'status',
        'priority',
        'assigned_at',
        'first_response_at',
        'sla_expires_at',
        'is_disputed',
        'dispute_reason',
        'notes',
    ];

    protected $casts = [
        'status' => LeadStatus::class,
        'budget_min' => 'decimal:2',
        'budget_max' => 'decimal:2',
        'assigned_at' => 'datetime',
        'first_response_at' => 'datetime',
        'sla_expires_at' => 'datetime',
        'is_disputed' => 'boolean',
    ];

    public function pipelineStage(): BelongsTo
    {
        return $this->belongsTo(PipelineStage::class);
    }

    public function assignedAgent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function preferredLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'preferred_location_id');
    }
}

