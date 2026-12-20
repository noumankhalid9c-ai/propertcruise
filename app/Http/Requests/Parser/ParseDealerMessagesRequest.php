<?php

namespace App\Http\Requests\Parser;

use Illuminate\Foundation\Http\FormRequest;

class ParseDealerMessagesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'raw_messages' => 'nullable|string|max:2000000',
            'txt_file' => 'nullable|file|mimes:txt,md|max:10240',
            'legacy_mode' => 'nullable|boolean',
        ];
    }
}
