<?php

namespace App\Http\Requests\Parser;

use Illuminate\Foundation\Http\FormRequest;

class UpdateParserRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'phase_label' => 'nullable|string|max:80',
            'block_code' => 'nullable|string|max:30',
            'plot_number' => 'nullable|string|max:120',
            'demand_lac' => 'nullable|numeric|min:0',
            'size' => 'nullable|string|max:80',
            'property_type' => 'nullable|string|max:80',
            'corner_road' => 'nullable|string|max:160',
            'remarks' => 'nullable|string|max:1000',
            'dealer_name' => 'nullable|string|max:160',
            'estate_name' => 'nullable|string|max:180',
            'contact_number' => 'nullable|string|max:60',
            'review_status' => 'nullable|in:pending_review,approved,rejected',
        ];
    }
}
