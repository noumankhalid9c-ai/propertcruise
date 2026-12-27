<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryRequirementComment extends Model
{
    protected $fillable = [
        'company_id',
        'inventory_property_id',
        'user_id',
        'action',
        'comment',
        'old_value',
        'new_value',
    ];

    public function inventoryProperty(): BelongsTo
    {
        return $this->belongsTo(InventoryProperty::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
