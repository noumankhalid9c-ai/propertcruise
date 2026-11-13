<?php

namespace App\Traits;

use App\Services\Audit\AuditLogger;

trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(function ($model) {
            AuditLogger::log(
                event: 'created',
                auditableType: static::class,
                auditableId: $model->getKey(),
                newValues: $model->getAttributes(),
                description: class_basename($model).' created.'
            );
        });

        static::updated(function ($model) {
            $dirty = $model->getDirty();
            $original = array_intersect_key($model->getOriginal(), $dirty);

            AuditLogger::log(
                event: 'updated',
                auditableType: static::class,
                auditableId: $model->getKey(),
                oldValues: $original,
                newValues: $dirty,
                description: class_basename($model).' updated.'
            );
        });

        static::deleted(function ($model) {
            AuditLogger::log(
                event: 'deleted',
                auditableType: static::class,
                auditableId: $model->getKey(),
                oldValues: $model->getOriginal(),
                description: class_basename($model).' deleted.'
            );
        });
    }
}

