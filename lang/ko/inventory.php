<?php

return [
    'title' => '재고',
    'subtitle' => '상품별 선택 재고와 기록되는 이동 내역.',
    'direction' => [
        'in' => '입고',
        'out' => '출고',
    ],
    'fields' => [
        'product' => '상품',
        'stock' => '재고',
        'unit' => '단위',
        'cost' => '원가',
        'movement' => '이동',
        'quantity' => '수량',
        'reason' => '사유',
        'date' => '날짜',
        'user' => '사용자',
    ],
    'adjust_title' => '재고 조정',
    'adjust' => '조정',
    'add_stock' => '재고 추가',
    'remove_stock' => '재고 차감',
    'empty' => '재고 이동 내역이 없습니다.',
    'enabled_hint' => '재고는 설정에서 활성화합니다. 재고 관리가 켜진 상품만 조정됩니다.',
    'low_stock' => '재고 부족',
    'negative_allowed' => '음수 재고도 허용하고 기록합니다. 판매는 차단되지 않습니다.',
    'movements' => '이동 내역',
    'current_stock' => '현재 재고',
    'saved' => '재고 이동이 기록되었습니다.',
    'quantity_required' => '0보다 큰 수량을 입력하세요.',
];
