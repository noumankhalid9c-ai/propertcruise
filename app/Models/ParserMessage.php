<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ParserMessage extends Model
{
    protected $fillable = [
        'company_id', 'batch_id', 'user_id', 'message_index', 'raw_message',
        'dealer_name', 'estate_name', 'contact_number', 'additional_contacts',
        'status', 'received_at',
    ];

    protected $casts = [
        'additional_contacts' => 'array',
        'received_at' => 'datetime',
    ];

    public function batch(): BelongsTo
    {
        return $this->belongsTo(ParserBatch::class, 'batch_id');
    }

    public function records(): HasMany
    {
        return $this->hasMany(ParserRecord::class, 'parser_message_id')->orderBy('id');
    }
}
