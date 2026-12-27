<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ParserBatch extends Model
{
    protected $fillable = [
        'company_id', 'user_id', 'batch_code', 'source_type', 'raw_content',
        'total_messages', 'total_records', 'parser_version', 'status',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ParserMessage::class, 'batch_id')->orderBy('message_index');
    }

    public function records(): HasMany
    {
        return $this->hasMany(ParserRecord::class, 'batch_id')->orderBy('id');
    }
}
