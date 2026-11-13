<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PipelineStage extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'company_id',
        'name',
        'slug',
        'color',
        'order_index',
        'is_won',
        'is_lost',
        'is_default',
        'sla_hours',
    ];

    protected $casts = [
        'order_index' => 'integer',
        'is_won' => 'boolean',
        'is_lost' => 'boolean',
        'is_default' => 'boolean',
        'sla_hours' => 'integer',
    ];

    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class);
    }
}

