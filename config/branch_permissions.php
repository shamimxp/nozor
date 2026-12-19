<?php

return [
    'guard' => 'branch',
    'admin_role' => 'Branch Admin',

    'modules' => [
        'dashboard' => [
            'label' => 'Dashboard',
            'actions' => ['list'],
        ],
        'role' => [
            'label' => 'Roles',
            'actions' => ['show', 'add', 'edit', 'delete'],
        ],
        'user' => [
            'label' => 'Branch Users',
            'actions' => ['show', 'add', 'edit', 'delete', 'restore', 'delete-permanently'],
        ],
        'category' => [
            'label' => 'Categories',
            'actions' => ['list', 'create', 'edit'],
        ],
        'sub_category' => [
            'label' => 'Sub Categories',
            'actions' => ['list', 'create', 'edit'],
        ],
        'sub_sub_category' => [
            'label' => 'Sub Sub Categories',
            'actions' => ['list', 'create', 'edit'],
        ],
        'unit' => [
            'label' => 'Units',
            'actions' => ['list', 'create', 'edit'],
        ],
        'product' => [
            'label' => 'Products',
            'actions' => ['list', 'create', 'edit', 'show'],
        ],
        'pos_order' => [
            'label' => 'POS & Orders',
            'actions' => ['list', 'create', 'show', 'edit', 'delete'],
        ],
        'inventory_purchase' => [
            'label' => 'Purchases',
            'actions' => ['list', 'create', 'edit', 'show', 'delete'],
        ],
        'stock_transfer' => [
            'label' => 'Stock Transfers',
            'actions' => ['list', 'create', 'edit', 'show', 'delete'],
        ],
        'expense' => [
            'label' => 'Expenses',
            'actions' => ['list', 'create', 'edit', 'delete'],
        ],
    ],
];
