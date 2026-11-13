<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiGenerationLog extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'company_id',
        'user_id',
        'task_type',
        'prompt',
        'response_text',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

