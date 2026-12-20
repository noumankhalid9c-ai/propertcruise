<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryProperty extends Model
{
    public const STATUSES = [
        'Available',
        'Reserved',
        'Sold',
        'Hold',
        'Pending Verification',
        'Inactive',
    ];

    protected $fillable = [
        'source_sheet_id',
        'source_worksheet',
        'source_row_id',
        'source_row_number',
        'source_origin',
        'content_hash',
        'source_data',
        'sheet_date',
        'phase',
        'block',
        'plot_no',
        'demand',
        'size',
        'property_type',
        'corner_road',
        'dealer_name',
        'estate',
        'phone_number',
        'remarks',
        'sheet_status',
        'team_member',
        'search_text',
        'internal_status',
        'is_global_lead',
        'converted_lead_id',
        'converted_at',
        'converted_by_user_id',
        'is_deleted_from_sheet',
        'last_synced_at',
    ];

    protected $casts = [
        'source_data' => 'array',
        'demand' => 'decimal:2',
        'is_global_lead' => 'boolean',
        'is_deleted_from_sheet' => 'boolean',
        'converted_at' => 'datetime',
        'last_synced_at' => 'datetime',
    ];

    public function convertedLead(): BelongsTo
    {
        return $this->belongsTo(Lead::class, 'converted_lead_id');
    }

    public function convertedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'converted_by_user_id');
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(InventoryActivityLog::class)->latest();
    }

    /**
     * Normalize the contact number into international digits (e.g. 923219450484) for WhatsApp.
     */
    public function whatsappPhone(): ?string
    {
        $raw = trim((string) ($this->phone_number ?? ''));
        if ($raw === '' || ! preg_match('/\d{7,}/', $raw)) {
            $waRaw = trim((string) ($this->source_data['WHATAPP'] ?? $this->source_data['WhatsApp'] ?? ''));
            if ($waRaw !== '' && preg_match('/\d{7,}/', $waRaw)) {
                $raw = $waRaw;
            }
        }

        $digits = preg_replace('/\D+/', '', $raw);
        if (! $digits || strlen($digits) < 7) {
            return null;
        }

        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }

        if (strlen($digits) === 10 && str_starts_with($digits, '3')) {
            $digits = '92' . $digits;
        } elseif (strlen($digits) === 11 && str_starts_with($digits, '03')) {
            $digits = '92' . substr($digits, 1);
        }

        return $digits;
    }

    /**
     * Build a pre-filled WhatsApp deep link (whatsapp:// for native app or https://wa.me/ for web).
     */
    public function whatsappUrl(bool $nativeApp = true): ?string
    {
        $phone = $this->whatsappPhone();
        if (! $phone) {
            return null;
        }

        $parts = array_filter([
            $this->dealer_name ? "Assalam-o-Alaikum {$this->dealer_name}," : 'Assalam-o-Alaikum,',
            'I am contacting you regarding property in Property Cruise Inventory:',
            $this->phase ? "Phase: {$this->phase}" : null,
            $this->block ? "Block: {$this->block}" : null,
            $this->plot_no ? "Plot No: {$this->plot_no}" : null,
            $this->size ? "Size: {$this->size}" : null,
            $this->demand !== null ? "Demand: " . number_format((float) $this->demand, 0) . " Lacs" : null,
            $this->corner_road ? "Feature: {$this->corner_road}" : null,
        ]);

        $text = rawurlencode(implode("\n", $parts));

        return $nativeApp
            ? "whatsapp://send?phone={$phone}&text={$text}"
            : "https://wa.me/{$phone}?text={$text}";
    }
}
