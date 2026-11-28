<?php

namespace App\Services;

use App\Enums\DigitalEventType;
use App\Models\CustomerSession;
use App\Models\DigitalEvent;
use App\Models\Order;
use App\Models\ServiceRequest;
use App\Models\TableQrCode;

class DigitalEventService
{
    public function recordScan(TableQrCode $qr, CustomerSession $customer): DigitalEvent
    {
        return $this->record(DigitalEventType::QrScan, [
            'dining_table_id' => $qr->dining_table_id,
            'table_qr_code_id' => $qr->id,
            'customer_session_id' => $customer->id,
        ]);
    }

    public function recordOrder(Order $order): DigitalEvent
    {
        return $this->record(DigitalEventType::DigitalOrder, [
            'dining_table_id' => $order->session?->dining_table_id,
            'order_id' => $order->id,
        ]);
    }

    public function recordConfirmation(Order $order): DigitalEvent
    {
        return $this->record(DigitalEventType::DigitalOrderConfirmed, [
            'dining_table_id' => $order->session?->dining_table_id,
            'order_id' => $order->id,
        ]);
    }

    public function recordServiceRequest(ServiceRequest $request): DigitalEvent
    {
        return $this->record(DigitalEventType::ServiceRequest, [
            'dining_table_id' => $request->session?->dining_table_id,
            'customer_session_id' => $request->customer_session_id,
            'service_request_id' => $request->id,
        ]);
    }

    /** @param  array<string, mixed>  $attributes */
    private function record(DigitalEventType $type, array $attributes): DigitalEvent
    {
        return DigitalEvent::query()->create([
            'type' => $type,
            'occurred_at' => now(),
            ...$attributes,
        ]);
    }
}
