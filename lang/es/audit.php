<?php

return [
    'title' => 'Auditoría',
    'subtitle' => 'Historial de acciones sensibles realizadas en esta instalación.',
    'system' => 'Sistema',
    'empty' => 'Todavía no hay eventos registrados.',
    'empty_hint' => 'Las acciones de inicio de sesión, configuración y usuarios aparecerán aquí.',
    'filter_event' => 'Evento',
    'filter_user' => 'Usuario',
    'filter_from' => 'Desde',
    'filter_to' => 'Hasta',
    'all_events' => 'Todos los eventos',
    'all_users' => 'Todos los usuarios',
    'details' => 'Detalles',
    'old_values' => 'Antes',
    'new_values' => 'Después',
    'no_changes' => 'Sin cambios registrados.',
    'events' => [
        'auth' => [
            'login' => 'Inicio de sesión',
            'logout' => 'Cierre de sesión',
            'failed' => 'Intento de acceso fallido',
            'password_reset_requested' => 'Solicitud de recuperación',
            'password_reset_completed' => 'Contraseña restablecida',
            'password_changed' => 'Contraseña cambiada',
        ],
        'settings' => [
            'updated' => 'Configuración actualizada',
        ],
        'catalog' => [
            'changed' => 'Catálogo actualizado',
        ],
        'dining' => [
            'table_opened' => 'Mesa abierta',
            'table_closed' => 'Mesa cerrada',
            'table_transferred' => 'Mesa trasladada',
            'table_merged' => 'Mesas unidas',
            'bill_requested' => 'Precuenta solicitada',
            'bill_request_cancelled' => 'Solicitud de precuenta cancelada',
        ],
        'order' => [
            'item_added' => 'Artículo agregado al pedido',
            'item_removed' => 'Artículo quitado del pedido',
        ],
        'kitchen' => [
            'ticket_created' => 'Comanda enviada a cocina',
            'ticket_status_changed' => 'Estado de comanda actualizado',
            'ticket_reprinted' => 'Comanda reimpresa',
            'print_confirmed' => 'Impresión confirmada',
            'print_failed' => 'Fallo de impresión registrado',
        ],
        'user' => [
            'created' => 'Usuario creado',
            'updated' => 'Usuario actualizado',
            'activated' => 'Usuario activado',
            'deactivated' => 'Usuario desactivado',
            'password_reset' => 'Contraseña de usuario restablecida',
        ],
    ],
    'fields' => [
        'event' => 'Evento',
        'actor' => 'Usuario',
        'subject' => 'Entidad',
        'ip' => 'IP',
        'date' => 'Fecha',
        'description' => 'Descripción',
    ],
];
