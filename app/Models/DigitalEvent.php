<?php

namespace App\Models;

use App\Enums\DigitalEventType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'type',
    'dining_table_id',
    'table_qr_code_id',
    'customer_session_id',
    'order_id',
    'service_request_id',
    'occurred_at',
])]
class DigitalEvent extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'type' => DigitalEventType::class,
            'occurred_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<DiningTable, $this> */
    public function table(): BelongsTo
    {
        return $this->belongsTo(DiningTable::class, 'dining_table_id');
    }

    /** @return BelongsTo<TableQrCode, $this> */
    public function qr(): BelongsTo
    {
        return $this->belongsTo(TableQrCode::class, 'table_qr_code_id');
    }

    /** @return BelongsTo<CustomerSession, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(CustomerSession::class, 'customer_session_id');
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    /** @return BelongsTo<ServiceRequest, $this> */
    public function serviceRequest(): BelongsTo
    {
        return $this->belongsTo(ServiceRequest::class, 'service_request_id');
    }
}
