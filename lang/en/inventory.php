<?php

return [
    'title' => 'Inventory',
    'subtitle' => 'Optional per-product stock with audited movements.',
    'direction' => [
        'in' => 'In',
        'out' => 'Out',
    ],
    'fields' => [
        'product' => 'Product',
        'stock' => 'Stock',
        'unit' => 'Unit',
        'cost' => 'Cost',
        'movement' => 'Movement',
        'quantity' => 'Quantity',
        'reason' => 'Reason',
        'date' => 'Date',
        'user' => 'User',
    ],
    'adjust_title' => 'Adjust stock',
    'adjust' => 'Adjust',
    'add_stock' => 'Add stock',
    'remove_stock' => 'Remove stock',
    'empty' => 'There are no stock movements yet.',
    'enabled_hint' => 'Inventory is enabled in Settings. Only products with stock tracking are adjusted.',
    'low_stock' => 'Low stock',
    'negative_allowed' => 'The system allows negative stock and records it; sales are not blocked.',
    'movements' => 'Movements',
    'current_stock' => 'Current stock',
    'saved' => 'Stock movement recorded successfully.',
    'quantity_required' => 'Enter a quantity greater than zero.',
];
