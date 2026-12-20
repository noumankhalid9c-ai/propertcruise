<?php

namespace App\Http\Requests\Parser;

use Illuminate\Foundation\Http\FormRequest;

class StoreDhaLocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'level' => 'required|in:phase,subproject,block',
            'dha_phase_id' => 'nullable|integer|exists:dha_phases,id',
            'dha_subproject_id' => 'nullable|integer|exists:dha_subprojects,id',
            'code' => 'nullable|string|max:30',
            'name' => 'required|string|max:120',
            'category' => 'nullable|in:residential,commercial,extension,sector,mixed',
            'aliases' => 'nullable|string|max:500',
            'is_active' => 'nullable|boolean',
        ];
    }
}
