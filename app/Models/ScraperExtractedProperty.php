<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScraperExtractedProperty extends Model
{
    protected $fillable = [
        'batch_id',
        'scraper_message_id',
        'date_received',
        'message_date',
        'extraction_date',
        'project',
        'phase',
        'block',
        'plot_number',
        'property_pair',
        'size',
        'property_type',
        'demand',
        'demand_unit',
        'corner',
        'facing',
        'park_facing',
        'road_facing',
        'two_side_open',
        'road_width',
        'possession',
        'ndc_status',
        'transfer_status',
        'documents',
        'dealer_name',
        'dealer_phone',
        'estate_agency',
        'remarks',
        'source_line',
        'original_data',
        'extraction_status',
        'extraction_confidence',
        'confidence_score',
        'uncertain_fields',
        'is_verified',
        'inventory_conversion_status',
        'inventory_property_id',
        'converted_lead_id',
        'converted_at',
        'conversion_error',
    ];

    protected $casts = [
        'demand' => 'decimal:2',
        'park_facing' => 'boolean',
        'road_facing' => 'boolean',
        'two_side_open' => 'boolean',
        'original_data' => 'array',
        'uncertain_fields' => 'array',
        'is_verified' => 'boolean',
        'extraction_date' => 'datetime',
        'converted_at' => 'datetime',
    ];

    public function batch(): BelongsTo
    {
        return $this->belongsTo(ScraperBatch::class, 'batch_id');
    }

    public function message(): BelongsTo
    {
        return $this->belongsTo(ScraperMessage::class, 'scraper_message_id');
    }

    public function inventoryProperty(): BelongsTo
    {
        return $this->belongsTo(InventoryProperty::class);
    }

    public function convertedLead(): BelongsTo
    {
        return $this->belongsTo(Lead::class, 'converted_lead_id');
    }
}
