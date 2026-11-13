<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Services\Audit\AuditLogger;
use App\Services\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CompanySettingsController extends Controller
{
    public function __construct(protected TenantContext $tenantContext)
    {
    }

    public function show(): JsonResponse
    {
        $company = $this->tenantContext->getTenant()->load(['settings', 'domains']);
        return $this->success($company);
    }

    public function update(Request $request): JsonResponse
    {
        $company = $this->tenantContext->getTenant();

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'phone' => 'nullable|string|max:50',
            'whatsapp' => 'nullable|string|max:50',
            'address' => 'nullable|string',
            'city' => 'nullable|string|max:100',
            'logo_url' => 'nullable|url',
            'primary_color' => ['nullable', 'regex:/^#([a-fA-F0-9]{3}|[a-fA-F0-9]{6})$/'],
            'settings' => 'nullable|array',
        ]);

        $company->update(collect($validated)->except('settings')->toArray());

        if (!empty($validated['settings'])) {
            foreach ($validated['settings'] as $key => $value) {
                $company->setSetting($key, (string)$value);
            }
        }

        AuditLogger::log(
            event: 'company_settings_updated',
            auditableType: get_class($company),
            auditableId: $company->id,
            description: "Settings updated for company {$company->name}."
        );

        return $this->success($company->fresh(['settings', 'domains']), 'Company profile and settings updated.');
    }
}

