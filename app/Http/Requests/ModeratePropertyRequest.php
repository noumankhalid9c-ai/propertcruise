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
            'action' => [
                'required',
                'string',
                'in:approve,publish,reject,request_changes,archive,verify,unverify,feature,unfeature,mark_duplicate,dismiss_duplicate,extend_expiry',
            ],
            'rejection_reason' => ['required_if:action,reject', 'nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'original_property_id' => ['required_if:action,mark_duplicate', 'nullable', 'integer', 'exists:properties,id'],
            'duration_days' => ['nullable', 'integer', 'min:1', 'max:365'],
            'additional_days' => ['nullable', 'integer', 'min:1', 'max:365'],
        ];
    }
}
