<?php

namespace App\Http\Requests\Intelligence;

use Illuminate\Foundation\Http\FormRequest;

class StoreIntelLocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'level' => 'required|in:country,state,city,society,phase,block',
            'name' => 'required|string|max:150',
            'parent_id' => 'nullable|integer|min:1',
            'iso_code' => 'nullable|string|max:10',
            'currency_code' => 'nullable|string|max:10',
            'phone_code' => 'nullable|string|max:12',
        ];
    }
}
