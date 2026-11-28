<?php

namespace App\Models;

use App\Enums\ServiceRequestStatus;
use App\Enums\ServiceRequestType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'table_session_id',
    'customer_session_id',
    'type',
    'status',
    'message',
    'attended_by',
    'attended_at',
    'finished_by',
    'finished_at',
])]
class ServiceRequest extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'type' => ServiceRequestType::class,
            'status' => ServiceRequestStatus::class,
            'attended_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<TableSession, $this> */
    public function session(): BelongsTo
    {
        return $this->belongsTo(TableSession::class, 'table_session_id');
    }

    /** @return BelongsTo<CustomerSession, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(CustomerSession::class, 'customer_session_id');
    }

    /** @return BelongsTo<User, $this> */
    public function attendant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'attended_by');
    }

    public function elapsedSeconds(): int
    {
        return (int) $this->created_at->diffInSeconds(now());
    }

    public function elapsedLabel(): string
    {
        $minutes = intdiv($this->elapsedSeconds(), 60);

        if ($minutes < 1) {
            return __('service_requests.just_now');
        }

        return __('service_requests.minutes_ago', ['minutes' => $minutes]);
    }
}
