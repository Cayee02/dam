<?php

namespace App\Services;

use App\Enums\AuditEvent;
use App\Models\AuditLog;
use App\Models\User;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use UnitEnum;

class AuditLogger
{
    /**
     * @param  array<string, mixed>  $oldValues
     * @param  array<string, mixed>  $newValues
     */
    public function log(
        AuditEvent $event,
        ?Model $subject = null,
        array $oldValues = [],
        array $newValues = [],
        ?string $description = null,
        ?User $actor = null,
    ): AuditLog {
        $user = $actor ?? Auth::user();

        return AuditLog::create([
            'user_id' => $user?->getKey(),
            'event' => $event,
            'auditable_type' => $subject?->getMorphClass(),
            'auditable_id' => $subject?->getKey(),
            'description' => $description ? Str::limit($description, 255) : null,
            'old_values' => $oldValues !== [] ? $this->sanitize($oldValues) : null,
            'new_values' => $newValues !== [] ? $this->sanitize($newValues) : null,
            'ip_address' => request()->ip(),
            'user_agent' => Str::limit((string) request()->userAgent(), 255),
        ]);
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function sanitize(array $values): array
    {
        $sensitive = [
            'password',
            'password_confirmation',
            'current_password',
            'token',
            'remember_token',
            '_token',
        ];

        return collect(Arr::except($values, $sensitive))
            ->map(function (mixed $value): mixed {
                if ($value instanceof UnitEnum) {
                    return $value->value;
                }

                if ($value instanceof DateTimeInterface) {
                    return $value->format(DATE_ATOM);
                }

                if ($value instanceof UploadedFile) {
                    return $value->getClientOriginalName();
                }

                if ($value instanceof Model) {
                    return $value->getKey();
                }

                if (is_array($value)) {
                    return $this->sanitize($value);
                }

                return $value;
            })
            ->all();
    }
}
