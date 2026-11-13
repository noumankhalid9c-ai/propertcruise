<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ModeratePropertyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'action' => ['required', 'string', 'in:approve,reject,verify,unverify,feature,unfeature'],
            'rejection_reason' => ['required_if:action,reject', 'nullable', 'string'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}

