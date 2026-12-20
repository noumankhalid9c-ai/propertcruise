<?php

namespace App\Http\Requests\Intelligence;

use Illuminate\Foundation\Http\FormRequest;

class ReviewIntelPropertyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'action' => 'required|in:approve,edit,reject',
            'plot_number' => 'nullable|string|max:120',
            'property_type' => 'nullable|string|max:60',
            'size_raw' => 'nullable|string|max:80',
            'intent' => 'nullable|in:sale,rent,wanted',
            'notes' => 'nullable|string|max:1000',
        ];
    }
}
