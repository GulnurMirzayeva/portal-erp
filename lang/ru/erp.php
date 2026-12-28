<?php

return [
    'roles' => [
        'owner' => 'Владелец',
        'director' => 'Директор',
        'hr' => 'HR',
        'curator' => 'Куратор',
        'branch_admin' => 'Админ филиала',
        'technician' => 'Техник',
        'accountant' => 'Бухгалтер',
        'staff' => 'Актёр / Ресепшн',
    ],

    'employee_statuses' => [
        'intern' => 'Стажёр',
        'active' => 'Работает',
        'on_vacation' => 'В отпуске',
        'sick_leave' => 'На больничном',
        'offboarding' => 'В процессе увольнения',
        'dismissed' => 'Уволен',
        'inactive' => 'Деактивирован',
    ],

    'branch_tabs' => [
        'games' => 'Игры',
        'structure' => 'Структура',
        'schedule' => 'График',
        'tabel' => 'Табель',
        'payroll' => 'Зарплата',
        'requests' => 'Заявления',
    ],

    'game_statuses' => [
        'active' => 'Работает',
        'repair' => 'На ремонте',
        'closed' => 'Закрыта',
        'preparing' => 'Готовится',
    ],

    'shift_statuses' => [
        'absent' => 'Не пришёл',
        'on_shift' => 'На смене',
        'left' => 'Ушёл',
        'on_vacation' => 'В отпуске',
        'empty' => 'Свободно',
        'under_review' => 'На проверке',
    ],

    'shifts' => [
        'first' => 'Первая смена',
        'second' => 'Вторая смена',
        'staff_full' => 'Штат заполнен',
    ],

    'brands' => [
        'portal_games' => 'Portal Games',
        'portal_kids' => 'Portal Kids',
    ],
];
