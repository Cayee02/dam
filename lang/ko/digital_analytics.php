<?php

return [
    'title' => '디지털 분석',
    'subtitle' => '실제 기록된 이벤트만 표시합니다: QR 방문, 디지털 주문, 서비스 요청.',
    'events' => [
        'qr_scan' => 'QR 첫 방문',
        'digital_order' => '디지털 주문 전송',
        'digital_order_confirmed' => '직원이 주문 확인',
        'service_request' => '서비스 요청',
    ],
    'fields' => [
        'from' => '시작일',
        'to' => '종료일',
        'date' => '날짜',
        'count' => '건수',
    ],
    'stats' => [
        'scans' => 'QR 방문',
        'orders' => '디지털 주문',
        'confirmed' => '확인됨',
        'requests' => '요청',
        'avg_attention' => '평균 응답',
        'conversion' => '전환율',
        'conversion_hint' => 'QR 방문당 전송된 주문',
    ],
    'minutes' => '분',
    'by_day' => '일별 활동',
    'by_table' => '테이블별 활동',
    'by_request_type' => '유형별 요청',
    'by_order_status' => '상태별 주문',
    'empty' => '이 기간에는 디지털 활동이 없습니다.',
    'empty_hint' => '고객이 QR을 스캔하거나 주문을 보내면 여기에 표시됩니다.',
    'source_hint' => '데이터는 시스템이 기록한 이벤트에서 나옵니다. 페이지 조회나 수금 금액은 포함되지 않으며, 현금과 결제는 별도 보고서에서 확인하세요.',
];
