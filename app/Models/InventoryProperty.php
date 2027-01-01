<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Throwable;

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

    public const REQUIREMENT_STATUSES = [
        'Open',
        'In Progress',
        'Matched',
        'Closed',
    ];

    protected $fillable = [
        'company_id',
        'source_sheet_id',
        'source_worksheet',
        'source_row_id',
        'source_row_number',
        'source_origin',
        'content_hash',
        'source_data',
        'sheet_date',
        'sort_date',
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
        'original_message',
        'requirements',
        'requirement_status',
        'requirement_updated_at',
        'requirement_updated_by',
        'sheet_status',
        'team_member',
        'search_text',
        'internal_status',
        'is_global_lead',
        'converted_lead_id',
        'converted_at',
        'converted_by_user_id',
        'is_deleted_from_sheet',
        'is_locally_edited',
        'is_starred',
        'last_synced_at',
    ];

    protected $casts = [
        'source_data' => 'array',
        'demand' => 'decimal:2',
        'is_global_lead' => 'boolean',
        'is_deleted_from_sheet' => 'boolean',
        'is_locally_edited' => 'boolean',
        'is_starred' => 'boolean',
        'sort_date' => 'date',
        'converted_at' => 'datetime',
        'requirement_updated_at' => 'datetime',
        'last_synced_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $model): void {
            if ($model->isDirty('sheet_date') || ($model->sheet_date !== null && $model->sort_date === null)) {
                $model->sort_date = self::parseSheetDate($model->sheet_date);
            }
        });
    }

    /**
     * Parse heterogeneous sheet date strings (e.g. "17/12/2026", "4/5/2026", "6-Oct-26", "22-Sep-26") into Y-m-d.
     */
    public static function parseSheetDate(?string $raw): ?string
    {
        $val = trim((string) $raw);
        if ($val === '' || $val === '-') {
            return null;
        }

        foreach (['d/m/Y', 'j/n/Y', 'd-M-y', 'j-M-y', 'd-M-Y', 'j-M-Y', 'Y-m-d', 'd-m-Y', 'j-n-Y', 'm/d/Y'] as $fmt) {
            try {
                $dt = Carbon::createFromFormat('!' . $fmt, $val);
                if ($dt !== false) {
                    return $dt->format('Y-m-d');
                }
            } catch (Throwable) {
                // continue
            }
        }

        try {
            return Carbon::parse(str_replace('/', '-', $val))->format('Y-m-d');
        } catch (Throwable) {
            return null;
        }
    }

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

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function requirementComments(): HasMany
    {
        return $this->hasMany(InventoryRequirementComment::class)->latest();
    }

    public function requirementUpdatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requirement_updated_by');
    }
}
