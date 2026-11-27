<?php

namespace App\Models\Concerns;

use App\Models\ActivityLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(function ($model) {
            static::writeAudit($model, 'CREATE', null, $model->getAttributes());
        });

        static::updated(function ($model) {
            $changes = $model->getChanges();
            unset($changes['updated_at']);
            if (!$changes) return;

            $old = [];
            foreach (array_keys($changes) as $key) {
                $old[$key] = $model->getOriginal($key);
            }
            static::writeAudit($model, 'UPDATE', $old, $changes);
        });

        static::deleted(function ($model) {
            static::writeAudit($model, 'DELETE', $model->getAttributes(), null);
        });
    }

    private static function writeAudit($model, string $action, ?array $old, ?array $new): void
    {
        try {
            if (!Schema::hasTable('activity_logs')) return;

            $sanitize = function (?array $data): ?array {
                if ($data === null) return null;
                foreach (['password', 'remember_token'] as $secret) unset($data[$secret]);
                return $data;
            };

            ActivityLog::create([
                'user_id' => Auth::id(),
                'action' => $action,
                'entity_type' => class_basename($model),
                'entity_id' => (string) $model->getKey(),
                'old_values' => $sanitize($old),
                'new_values' => $sanitize($new),
                'url' => app()->runningInConsole() ? 'console' : request()->path(),
                'ip_address' => app()->runningInConsole() ? null : request()->ip(),
                'user_agent' => app()->runningInConsole() ? null : request()->userAgent(),
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
