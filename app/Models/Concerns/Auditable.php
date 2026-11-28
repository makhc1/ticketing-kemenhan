<?php

namespace App\Models\Concerns;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(function (Model $model): void {
            self::writeAuditLog('created', $model, null, self::sanitizeAuditAttributes($model->getAttributes()));
        });

        static::updated(function (Model $model): void {
            $changes = self::sanitizeAuditAttributes($model->getChanges());
            unset($changes['updated_at']);

            if ($changes === []) {
                return;
            }

            $original = [];
            foreach (array_keys($changes) as $key) {
                $original[$key] = $model->getOriginal($key);
            }

            self::writeAuditLog('updated', $model, self::sanitizeAuditAttributes($original), $changes);
        });

        static::deleted(function (Model $model): void {
            self::writeAuditLog('deleted', $model, self::sanitizeAuditAttributes($model->getOriginal()), null);
        });
    }

    /**
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    protected static function writeAuditLog(string $action, Model $model, ?array $oldValues, ?array $newValues): void
    {
        if (app()->runningInConsole() && ! app()->runningUnitTests()) {
            return;
        }

        $request = request();

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => $action,
            'model_type' => class_basename($model),
            'model_id' => $model->getKey(),
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    protected static function sanitizeAuditAttributes(array $attributes): array
    {
        foreach (['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'] as $secret) {
            unset($attributes[$secret]);
        }

        return $attributes;
    }
}
