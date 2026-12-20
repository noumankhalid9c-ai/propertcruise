<?php

namespace App\Http\Requests\Intelligence;

use Illuminate\Foundation\Http\FormRequest;

class IngestScraperMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'raw_message' => 'required|string|min:3|max:50000',
            'source_name' => 'nullable|string|max:100',
        ];
    }
}
