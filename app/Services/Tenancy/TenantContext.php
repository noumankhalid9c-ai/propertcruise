<?php

namespace App\Services\Tenancy;

use App\Models\Company;

class TenantContext
{
    protected ?Company $currentTenant = null;
    protected bool $bypassScope = false;

    public function setTenant(?Company $company): void
    {
        $this->currentTenant = $company;
    }

    public function getTenant(): ?Company
    {
        return $this->currentTenant;
    }

    public function getId(): ?int
    {
        return $this->currentTenant?->id;
    }

    public function check(): bool
    {
        return $this->currentTenant !== null;
    }

    public function setBypass(bool $bypass): void
    {
        $this->bypassScope = $bypass;
    }

    public function isBypassed(): bool
    {
        return $this->bypassScope;
    }

    /**
     * Run a callback while temporarily bypassing tenant isolation (used by Super Admin global queries).
     */
    public function withoutTenantScope(callable $callback)
    {
        $previous = $this->bypassScope;
        $this->bypassScope = true;

        try {
            return $callback();
        } finally {
            $this->bypassScope = $previous;
        }
    }
}

