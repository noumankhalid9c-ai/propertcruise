<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryActivityLog extends Model
{
    protected $fillable = [
        'inventory_property_id',
        'user_id',
        'action',
        'old_value',
        'new_value',
        'description',
        'metadata',
    ];

    protected $casts = [
        'metadata' => 'array',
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
