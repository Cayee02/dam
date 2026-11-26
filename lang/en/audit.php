<?php

return [
    'title' => 'Audit log',
    'subtitle' => 'History of sensitive actions performed in this installation.',
    'system' => 'System',
    'empty' => 'No events have been recorded yet.',
    'empty_hint' => 'Sign-in, settings and user actions will appear here.',
    'filter_event' => 'Event',
    'filter_user' => 'User',
    'filter_from' => 'From',
    'filter_to' => 'To',
    'all_events' => 'All events',
    'all_users' => 'All users',
    'details' => 'Details',
    'old_values' => 'Before',
    'new_values' => 'After',
    'no_changes' => 'No changes recorded.',
    'events' => [
        'auth' => [
            'login' => 'Signed in',
            'logout' => 'Signed out',
            'failed' => 'Failed sign-in attempt',
            'password_reset_requested' => 'Password reset requested',
            'password_reset_completed' => 'Password reset completed',
            'password_changed' => 'Password changed',
        ],
        'settings' => [
            'updated' => 'Settings updated',
        ],
        'catalog' => [
            'changed' => 'Catalog updated',
        ],
        'user' => [
            'created' => 'User created',
            'updated' => 'User updated',
            'activated' => 'User activated',
            'deactivated' => 'User deactivated',
            'password_reset' => 'User password reset',
        ],
    ],
    'fields' => [
        'event' => 'Event',
        'actor' => 'User',
        'subject' => 'Entity',
        'ip' => 'IP',
        'date' => 'Date',
        'description' => 'Description',
    ],
];
