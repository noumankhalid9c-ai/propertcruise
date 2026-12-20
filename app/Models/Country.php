<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Country extends Model
{
    protected $fillable = ['name', 'iso_code', 'currency_code', 'phone_code', 'is_verified'];

    protected $casts = ['is_verified' => 'boolean'];

    public function states(): HasMany
    {
        return $this->hasMany(State::class)->orderBy('name');
    }

    public function cities(): HasMany
    {
        return $this->hasMany(City::class)->orderBy('name');
    }
}
