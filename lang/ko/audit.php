<?php

return [
    'title' => '감사 로그',
    'subtitle' => '이 설치에서 수행된 중요한 작업의 기록입니다.',
    'system' => '시스템',
    'empty' => '아직 기록된 이벤트가 없습니다.',
    'empty_hint' => '로그인, 설정, 사용자 작업이 여기에 표시됩니다.',
    'filter_event' => '이벤트',
    'filter_user' => '사용자',
    'filter_from' => '시작일',
    'filter_to' => '종료일',
    'all_events' => '모든 이벤트',
    'all_users' => '모든 사용자',
    'details' => '상세',
    'old_values' => '변경 전',
    'new_values' => '변경 후',
    'no_changes' => '기록된 변경 사항이 없습니다.',
    'events' => [
        'auth' => [
            'login' => '로그인',
            'logout' => '로그아웃',
            'failed' => '로그인 실패',
            'password_reset_requested' => '비밀번호 재설정 요청',
            'password_reset_completed' => '비밀번호 재설정 완료',
            'password_changed' => '비밀번호 변경',
        ],
        'settings' => [
            'updated' => '설정 업데이트',
        ],
        'catalog' => [
            'changed' => '카탈로그 업데이트',
        ],
        'user' => [
            'created' => '사용자 생성',
            'updated' => '사용자 수정',
            'activated' => '사용자 활성화',
            'deactivated' => '사용자 비활성화',
            'password_reset' => '사용자 비밀번호 재설정',
        ],
    ],
    'fields' => [
        'event' => '이벤트',
        'actor' => '사용자',
        'subject' => '대상',
        'ip' => 'IP',
        'date' => '날짜',
        'description' => '설명',
    ],
];
