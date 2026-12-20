<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IntelLeadSource extends Model
{
    protected $fillable = ['name', 'channel_type', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];
}
