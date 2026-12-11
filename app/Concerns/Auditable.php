<?php

namespace App\Concerns;

use App\Models\Auditoria;
use Illuminate\Database\Eloquent\Model;

trait Auditable
{
    /** @var list<string> */
    private static array $auditExcludedAttributes = [
        'password',
        'remember_token',
        'active_session_id',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'updated_at',
    ];

    protected static function bootAuditable(): void
    {
        static::created(function (Model $model): void {
            self::recordAudit($model, 'creado', null, self::filterAuditValues($model->getAttributes()));
        });

        static::updated(function (Model $model): void {
            $changes = self::filterAuditValues($model->getChanges());

            if ($changes === []) {
                return;
            }

            $before = [];
            foreach (array_keys($changes) as $attribute) {
                $before[$attribute] = $model->getRawOriginal($attribute);
            }

            self::recordAudit($model, 'actualizado', $before, $changes);
        });

        static::deleted(function (Model $model): void {
            self::recordAudit($model, 'eliminado', self::filterAuditValues($model->getAttributes()), null);
        });
    }

    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    private static function recordAudit(Model $model, string $action, ?array $before, ?array $after): void
    {
        Auditoria::withoutEvents(function () use ($model, $action, $before, $after): void {
            Auditoria::create([
                'tienda_id' => $model->getAttribute('tienda_id'),
                'user_id' => auth()->id(),
                'auditable_type' => $model->getMorphClass(),
                'auditable_id' => $model->getKey(),
                'accion' => $action,
                'antes' => $before,
                'despues' => $after,
                'ip' => app()->runningInConsole() ? null : request()->ip(),
                'user_agent' => app()->runningInConsole() ? null : request()->userAgent(),
            ]);
        });
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private static function filterAuditValues(array $values): array
    {
        return array_diff_key($values, array_flip(self::$auditExcludedAttributes));
    }
}
