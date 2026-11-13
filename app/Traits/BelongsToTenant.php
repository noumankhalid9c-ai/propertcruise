<?php

namespace App\Traits;

use App\Models\Company;
use App\Scopes\TenantScope;
use App\Services\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope);

        static::creating(function ($model) {
            /** @var TenantContext $context */
            $context = app(TenantContext::class);

            if ($context->check() && empty($model->company_id)) {
                $model->company_id = $context->getId();
            }
        });
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    /**
     * Scope a query to only include models for a specific company id.
     */
    public function scopeForCompany($query, int $companyId)
    {
        return $query->withoutGlobalScope(TenantScope::class)->where('company_id', $companyId);
    }
}

