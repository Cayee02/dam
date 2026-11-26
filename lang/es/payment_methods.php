<?php

return [
    'title' => 'Métodos de pago',
    'subtitle' => 'Configura los medios que el restaurante acepta y si requieren referencia.',
    'new' => 'Nuevo método',
    'edit' => 'Editar método',
    'created' => 'Método de pago creado correctamente.',
    'updated' => 'Método de pago actualizado correctamente.',
    'empty' => 'No hay métodos de pago.',
    'empty_hint' => 'Crea los medios aceptados por el restaurante.',
    'code_help' => 'Código único en minúsculas, por ejemplo efectivo o tarjeta.',
    'reference_help' => 'Si está activo, el cajero deberá registrar una referencia al cobrar.',
    'delete_confirm' => '¿Eliminar :name? Solo afecta pagos futuros; no elimina cobros registrados.',
    'types' => [
        'cash' => 'Efectivo',
        'card' => 'Tarjeta',
        'pix' => 'PIX',
        'transfer' => 'Transferencia',
        'other' => 'Otro',
    ],
    'fields' => [
        'code' => 'Código',
        'name' => 'Nombre',
        'name_en' => 'Nombre en inglés',
        'name_ko' => 'Nombre en coreano',
        'type' => 'Tipo',
        'icon' => 'Icono',
        'requires_reference' => 'Requiere referencia',
        'active' => 'Activo',
        'sort_order' => 'Orden',
    ],
];
