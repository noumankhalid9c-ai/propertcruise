<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Central Domains
    |--------------------------------------------------------------------------
    | Domains where the main marketplace, landing page, and Super Admin run.
    */
    'central_domains' => array_filter(explode(',', env('TENANCY_CENTRAL_DOMAINS', 'propertycruise.com,www.propertycruise.com,localhost,127.0.0.1'))),

    /*
    |--------------------------------------------------------------------------
    | Header & Resolution Keys
    |--------------------------------------------------------------------------
    */
    'header_key' => 'X-Tenant-Slug',
    'id_header_key' => 'X-Company-ID',

    /*
    |--------------------------------------------------------------------------
    | Tenant Models
    |--------------------------------------------------------------------------
    | Models subject to tenant isolation via BelongsToTenant.
    */
    'tenant_models' => [
        \App\Models\User::class,
        \App\Models\Property::class,
        \App\Models\Lead::class,
        \App\Models\PipelineStage::class,
        \App\Models\AuditLog::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Quota and Billing Settings
    |--------------------------------------------------------------------------
    */
    'trial_days' => 14,
    'grace_period_days' => 7,
];

