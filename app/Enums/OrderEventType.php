<?php

namespace App\Enums;

enum OrderEventType: string
{
    case ItemAdded = 'item_added';
    case ItemRemoved = 'item_removed';
    case ItemCancelled = 'item_cancelled';
    case ItemReturned = 'item_returned';
    case RefundCompleted = 'refund_completed';
    case StockAdjusted = 'stock_adjusted';

    public function label(): string
    {
        return __('refunds.events.'.$this->value);
    }
}
