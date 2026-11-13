<?php

namespace App\Http\Requests;

use App\Enums\PackageTier;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class CreatePackageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'tier' => ['required', new Enum(PackageTier::class)],
            'slug' => ['required', 'string', 'max:100', 'unique:packages,slug'],
            'description' => ['nullable', 'string'],
            'monthly_price' => ['required', 'numeric', 'min:0'],
            'quarterly_price' => ['nullable', 'numeric', 'min:0'],
            'annual_price' => ['nullable', 'numeric', 'min:0'],
            'currency' => ['nullable', 'string', 'max:10'],
            'staff_limit' => ['required', 'integer', 'min:1'],
            'monthly_leads_limit' => ['required', 'integer', 'min:0'],
            'listing_limit' => ['required', 'integer', 'min:1'],
            'storage_mb' => ['required', 'integer', 'min:100'],
            'branches_limit' => ['nullable', 'integer', 'min:1'],
            'has_advanced_crm' => ['boolean'],
            'has_automated_lead_assignment' => ['boolean'],
            'has_whatsapp_integration' => ['boolean'],
            'has_white_label' => ['boolean'],
            'has_custom_domain' => ['boolean'],
            'has_payroll_and_attendance' => ['boolean'],
            'has_commission_engine' => ['boolean'],
            'has_social_scheduling' => ['boolean'],
            'has_ai_assistant' => ['boolean'],
            'is_public' => ['boolean'],
        ];
    }
}

