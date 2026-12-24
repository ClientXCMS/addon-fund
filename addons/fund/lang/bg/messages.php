<?php

/*
 * This file is part of the CLIENTXCMS project.
 * This file is the property of the CLIENTXCMS association. Any unauthorized use, reproduction, or download is prohibited.
 * For more information, please consult our support: clientxcms.com/client/support.
 * Year: 2024
 */
return [
    'transfer_title' => 'Прехвърляне на средства',
    'credit_title' => 'Добавяне на средства',
    'invoice' => [
        'add_credit' => 'Добавяне на :amount кредити',
    ],
    'recipient' => 'Получател',
    'transfer' => [
        'not_enough_funds' => 'Нямате достатъчно средства, за да направите този превод',
        'max_amount' => 'Максималната сума на превода е :amount',
        'min_amount' => 'Минималната сума за превод е :amount',
        'already_pending' => 'Вече има изчакващ превод. Моля, изчакайте, преди да направите друг.',
        'recipient_not_found' => 'Получателят не е намерен',
        'min_invoice' => 'Трябва да добавите поне :amount към акаунта си, за да направите превод',
        'title' => 'Прехвърляне на средства',
        'description' => 'Прехвърляне на средства между два акаунта',
        'recipient' => 'Имейл на акаунта на получателя',
        'btn' => 'Прехвърлете',
        'cancel' => 'Преводът е отменен',
        'not_cancellable' => 'Този превод вече не е изчакващ и не може да бъде отменен',
        'success' => 'Преводът е извършен успешно. Можете да го отмените в рамките на :minutes минути.',
    ],
    'card' => [
        'title' => 'Зареждане на акаунта ми',
        'description' => 'Заредете акаунта си, за да правите покупки на нашата платформа',
        'amount' => 'Сума за кредитиране',
        'gateway' => 'Метод на плащане',
        'currentbalance' => 'Текущ баланс',
        'next_balance' => 'Следващ баланс',
        'error' => 'Акаунтът ви не може да бъде зареден. Няма наличен метод на плащане. Моля, свържете се с поддръжката.',
    ],
    'transfer_table' => [
        'title' => 'История на трансферите',
    ],
    'admin' => [
        'transfers' => [
            'title' => 'Трансфери на средства',
            'transferred_at' => 'Прехвърлено на',
            'subtitle' => 'Вижте тук списъка на извършените парични преводи',
        ],
        'settings' => [
            'title' => 'Настройки за средства',
            'subtitle' => 'Управлявайте настройките на разширението за средства, включително минималните и максималните суми и преводите между акаунти.',
            'success' => 'Настройките са запазени успешно',
            'fields' => [
                'max_amount' => 'Максимална сума',
                'min_amount' => 'Минимална сума',
                'for_add_credit' => 'За добавяне на кредит',
                'for_transfer' => 'За преводи между акаунти',
                'minutes_delay' => 'Срок за преводи (в минути)',
                'minutes_delay_description' => 'Срок за превод между акаунтите',
                'min_invoice' => 'Минимален депозит, за да можете да направите превод',
                'min_invoice_description' => 'Сума, която трябва да е добавена към акаунта, за да е възможен превод. 0 за деактивиране',
                'authorize_between_accounts' => 'Разрешаване на преводи между акаунти',
            ],
        ],
    ],
];
