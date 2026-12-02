<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['kitchen_ticket_id', 'order_item_id', 'quantity', 'product_name', 'menu_code', 'modifiers_snapshot', 'observation'])]
class KitchenTicketItem extends Model
{
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:4',
        ];
    }

    /**
     * @return BelongsTo<KitchenTicket, $this>
     */
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(KitchenTicket::class, 'kitchen_ticket_id');
    }

    /**
     * @return BelongsTo<OrderItem, $this>
     */
    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function modifiersList(): array
    {
        if (! $this->modifiers_snapshot) {
            return [];
        }

        $decoded = json_decode($this->modifiers_snapshot, true);

        return is_array($decoded) ? $decoded : [];
    }
}
