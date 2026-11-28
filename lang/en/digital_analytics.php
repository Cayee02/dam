<?php

return [
    'title' => 'Digital analytics',
    'subtitle' => 'Only real recorded events: QR visits, digital orders and service requests.',
    'events' => [
        'qr_scan' => 'First visit via QR',
        'digital_order' => 'Digital order submitted',
        'digital_order_confirmed' => 'Order confirmed by staff',
        'service_request' => 'Service request',
    ],
    'fields' => [
        'from' => 'From',
        'to' => 'To',
        'date' => 'Date',
        'count' => 'Count',
    ],
    'stats' => [
        'scans' => 'QR visits',
        'orders' => 'Digital orders',
        'confirmed' => 'Confirmed',
        'requests' => 'Requests',
        'avg_attention' => 'Average response',
        'conversion' => 'Conversion',
        'conversion_hint' => 'Orders submitted per QR visit',
    ],
    'minutes' => 'min',
    'by_day' => 'Daily activity',
    'by_table' => 'Activity by table',
    'by_request_type' => 'Requests by type',
    'by_order_status' => 'Orders by status',
    'empty' => 'There is no digital activity in this period.',
    'empty_hint' => 'When customers scan a QR code or submit orders, they will appear here.',
    'source_hint' => 'Data comes from events recorded by the system. It excludes page views and collected amounts: cash and payments have their own reports.',
];
