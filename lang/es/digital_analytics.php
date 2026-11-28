<?php

return [
    'title' => 'Analítica digital',
    'subtitle' => 'Sólo eventos realmente registrados: QR, pedidos digitales y solicitudes de atención.',
    'events' => [
        'qr_scan' => 'Primera visita por QR',
        'digital_order' => 'Pedido digital enviado',
        'digital_order_confirmed' => 'Pedido confirmado por el personal',
        'service_request' => 'Solicitud de atención',
    ],
    'fields' => [
        'from' => 'Desde',
        'to' => 'Hasta',
        'date' => 'Fecha',
        'count' => 'Cantidad',
    ],
    'stats' => [
        'scans' => 'Visitas por QR',
        'orders' => 'Pedidos digitales',
        'confirmed' => 'Confirmados',
        'requests' => 'Solicitudes',
        'avg_attention' => 'Atención media',
        'conversion' => 'Conversión',
        'conversion_hint' => 'Pedidos enviados por visita QR',
    ],
    'minutes' => 'min',
    'by_day' => 'Actividad por día',
    'by_table' => 'Actividad por mesa',
    'by_request_type' => 'Solicitudes por tipo',
    'by_order_status' => 'Pedidos por estado',
    'empty' => 'No hay actividad digital en este período.',
    'empty_hint' => 'Cuando los clientes escaneen un QR o envíen pedidos, aparecerán aquí.',
    'source_hint' => 'Los datos provienen de los eventos registrados por el sistema. No incluyen visitas a páginas ni importes cobrados: la caja y los pagos se consultan en sus propios reportes.',
];
