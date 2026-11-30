<?php

return [
    'code' => 'Code :code',
    'support_hint' => 'If the problem continues, let the staff or an administrator know.',
    'portal' => [
        'hint' => 'If you need help, please ask the staff at your table.',
    ],
    '403' => [
        'title' => 'You do not have access to this section',
        'message' => 'Your account cannot open this tool. If you need it, ask an administrator for permission.',
        'hint' => 'You can go back to the dashboard or sign out to use another account.',
        'icon' => 'shield-lock',
    ],
    '404' => [
        'title' => 'We could not find this page',
        'message' => 'The link may have changed or the page may no longer exist.',
        'hint' => 'Go back to the dashboard to keep working.',
        'icon' => 'compass',
    ],
    '419' => [
        'title' => 'Your session expired',
        'message' => 'Too much time passed since your last action, or the link is no longer valid.',
        'hint' => 'Sign in again to continue. The data you saved is still there.',
        'icon' => 'clock-history',
    ],
    '429' => [
        'title' => 'Too many attempts',
        'message' => 'There were too many requests in a row. Please wait a few seconds before trying again.',
        'hint' => 'This protects your account and the restaurant service.',
        'icon' => 'hourglass-split',
    ],
    '500' => [
        'title' => 'Something went wrong',
        'message' => 'We could not complete the request. The error has been recorded.',
        'hint' => 'Try again; if it keeps happening, let an administrator know.',
        'icon' => 'exclamation-triangle',
    ],
    '503' => [
        'title' => 'We are under maintenance',
        'message' => 'The service is not available right now.',
        'hint' => 'Please try again in a few minutes.',
        'icon' => 'tools',
    ],
    'portal_404' => [
        'title' => 'This QR code is not available',
        'message' => 'The code may be incorrect, expired, or the table may no longer be active.',
        'hint' => 'Please ask the staff to help you with your table.',
        'icon' => 'qr-code',
    ],
    'actions' => [
        'dashboard' => 'Back to dashboard',
        'login' => 'Sign in',
        'logout' => 'Sign out',
        'retry' => 'Try again',
    ],
];
