<?php

return [
    'title' => '결제 수단',
    'subtitle' => '레스토랑에서 허용하는 수단과 참고번호 필요 여부를 설정하세요.',
    'new' => '새 수단',
    'edit' => '수단 수정',
    'created' => '결제 수단이 생성되었습니다.',
    'updated' => '결제 수단이 수정되었습니다.',
    'empty' => '결제 수단이 없습니다.',
    'empty_hint' => '레스토랑에서 허용하는 수단을 생성하세요.',
    'code_help' => '소문자 고유 코드입니다. 예: cash, card',
    'reference_help' => '활성화하면 계산원이 결제 시 참고번호를 입력해야 합니다.',
    'delete_confirm' => ':name을(를) 삭제할까요? 이후 결제에만 영향을 주며 기존 결제는 삭제되지 않습니다.',
    'types' => [
        'cash' => '현금',
        'card' => '카드',
        'pix' => 'PIX',
        'transfer' => '송금',
        'other' => '기타',
    ],
    'fields' => [
        'code' => '코드',
        'name' => '이름',
        'name_en' => '영문 이름',
        'name_ko' => '한글 이름',
        'type' => '유형',
        'icon' => '아이콘',
        'requires_reference' => '참고번호 필요',
        'active' => '활성',
        'sort_order' => '순서',
    ],
];
