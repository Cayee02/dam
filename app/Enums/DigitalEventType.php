<?php

namespace App\Enums;

enum DigitalEventType: string
{
    case QrScan = 'qr_scan';
    case DigitalOrder = 'digital_order';
    case DigitalOrderConfirmed = 'digital_order_confirmed';
    case ServiceRequest = 'service_request';

    public function label(): string
    {
        return __('digital_analytics.events.'.$this->value);
    }

    public function icon(): string
    {
        return match ($this) {
            self::QrScan => 'bi-qr-code',
            self::DigitalOrder => 'bi-journal-text',
            self::DigitalOrderConfirmed => 'bi-check2-circle',
            self::ServiceRequest => 'bi-bell',
        };
    }
}
