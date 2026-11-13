<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateStaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'phone' => ['nullable', 'string', 'max:50'],
            'whatsapp' => ['nullable', 'string', 'max:50'],
            'designation' => ['nullable', 'string', 'max:100'],
            'department' => ['nullable', 'string', 'max:100'],
            'manager_id' => ['nullable', 'exists:users,id'],
            'joining_date' => ['nullable', 'date'],
            'role' => [
                'required',
                'string',
                Rule::in([
                    UserRole::MANAGER->value,
                    UserRole::AGENT->value,
                    UserRole::ACCOUNTANT->value,
                    UserRole::MARKETING->value,
                ]),
            ],
        ];
    }
}

