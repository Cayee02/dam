<?php

return [
    'title' => 'Inventario',
    'subtitle' => 'Stock opcional por producto con movimientos auditados.',
    'direction' => [
        'in' => 'Entrada',
        'out' => 'Salida',
    ],
    'fields' => [
        'product' => 'Producto',
        'stock' => 'Stock',
        'unit' => 'Unidad',
        'cost' => 'Costo',
        'movement' => 'Movimiento',
        'quantity' => 'Cantidad',
        'reason' => 'Motivo',
        'date' => 'Fecha',
        'user' => 'Usuario',
    ],
    'adjust_title' => 'Ajustar stock',
    'adjust' => 'Ajustar',
    'add_stock' => 'Agregar existencia',
    'remove_stock' => 'Quitar existencia',
    'empty' => 'No hay movimientos de stock todavía.',
    'enabled_hint' => 'El inventario se activa en Configuración. Solo se ajustan productos con control de stock.',
    'low_stock' => 'Stock bajo',
    'negative_allowed' => 'El sistema permite stock negativo y lo registra; no bloquea la venta.',
    'movements' => 'Movimientos',
    'current_stock' => 'Stock actual',
    'saved' => 'Movimiento registrado correctamente.',
    'quantity_required' => 'Indica una cantidad mayor a cero.',
];
