<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ParserRecord extends Model
{
    protected $fillable = [
        'company_id', 'batch_id', 'parser_message_id', 'dha_phase_id', 'dha_subproject_id', 'dha_block_id',
        'listing_date', 'phase_label', 'subproject_label', 'block_code', 'plot_number',
        'original_plot_ref', 'combination_type', 'property_type', 'demand_lac', 'demand_raw',
        'size', 'corner_road', 'is_corner', 'road_width', 'remarks',
        'dealer_name', 'estate_name', 'contact_number', 'additional_contacts',
        'field_confidences', 'confidence_score', 'validation_warnings', 'unknown_location_flag',
        'review_status', 'inventory_property_id', 'approved_by_user_id', 'approved_at', 'user_corrections',
    ];

    protected $casts = [
        'demand_lac' => 'decimal:2',
        'is_corner' => 'boolean',
        'additional_contacts' => 'array',
        'field_confidences' => 'array',
        'validation_warnings' => 'array',
        'unknown_location_flag' => 'boolean',
        'approved_at' => 'datetime',
        'user_corrections' => 'array',
    ];

    public function batch(): BelongsTo { return $this->belongsTo(ParserBatch::class, 'batch_id'); }
    public function message(): BelongsTo { return $this->belongsTo(ParserMessage::class, 'parser_message_id'); }
    public function phase(): BelongsTo { return $this->belongsTo(DhaPhase::class, 'dha_phase_id'); }
    public function subproject(): BelongsTo { return $this->belongsTo(DhaSubproject::class, 'dha_subproject_id'); }
    public function block(): BelongsTo { return $this->belongsTo(DhaBlock::class, 'dha_block_id'); }
    public function inventoryProperty(): BelongsTo { return $this->belongsTo(InventoryProperty::class, 'inventory_property_id'); }
}
