<?php

namespace App\Scopes;

use App\Services\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class TenantScope implements Scope
{
    /**
     * Apply the scope to a given Eloquent query builder.
     */
    public function apply(Builder $builder, Model $model): void
    {
        /** @var TenantContext $context */
        $context = app(TenantContext::class);

        // If bypass is active, do not apply tenant filter
        if ($context->isBypassed()) {
            return;
        }

        // If a tenant is active, scope all queries to that tenant's company_id
        if ($context->check()) {
            $builder->where($model->qualifyColumn('company_id'), $context->getId());
        }
    }

    /**
     * Extend the query builder with convenience macros.
     */
    public function extend(Builder $builder): void
    {
        $builder->macro('withoutTenantScope', function (Builder $builder) {
            return $builder->withoutGlobalScope($this);
        });
    }
}

