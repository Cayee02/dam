<?php

return [
    'title' => 'Payment methods',
    'subtitle' => 'Configure the methods accepted by the restaurant and whether they require a reference.',
    'new' => 'New method',
    'edit' => 'Edit method',
    'created' => 'Payment method created successfully.',
    'updated' => 'Payment method updated successfully.',
    'empty' => 'There are no payment methods.',
    'empty_hint' => 'Create the methods accepted by the restaurant.',
    'code_help' => 'Unique lowercase code, for example cash or card.',
    'reference_help' => 'When enabled, the cashier must record a reference when charging.',
    'delete_confirm' => 'Delete :name? This only affects future payments; it does not remove recorded charges.',
    'types' => [
        'cash' => 'Cash',
        'card' => 'Card',
        'pix' => 'PIX',
        'transfer' => 'Transfer',
        'other' => 'Other',
    ],
    'fields' => [
        'code' => 'Code',
        'name' => 'Name',
        'name_en' => 'English name',
        'name_ko' => 'Korean name',
        'type' => 'Type',
        'icon' => 'Icon',
        'requires_reference' => 'Requires reference',
        'active' => 'Active',
        'sort_order' => 'Sort order',
    ],
];
