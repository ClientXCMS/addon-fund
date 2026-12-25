<?php

/*
 * This file is part of the CLIENTXCMS project.
 * This file is the property of the CLIENTXCMS association. Any unauthorized use, reproduction, or download is prohibited.
 * For more information, please consult our support: clientxcms.com/client/support.
 * Year: 2024
 */
return [
    'transfer_title' => '转移资金',
    'credit_title' => '信贷资金',
    'invoice' => [
        'add_credit' => '添加了 :amount 学分',
    ],
    'recipient' => '接受者',
    'transfer' => [
        'not_enough_funds' => '您没有足够的资金来进行此转账',
        'max_amount' => '最大转账金额为:amount',
        'min_amount' => '最低转账金额为:amount',
        'already_pending' => '转移已经等待处理。 请稍等后再进行另一项操作',
        'min_invoice' => '您必须至少添加 :amount 到您的帐户才能转账',
        'title' => '转移资金',
        'description' => '在两个账户之间转移资金',
        'recipient' => '收件人帐户电子邮件',
        'btn' => '转移',
        'cancel' => '转账已取消',
        'not_cancellable' => '此转账已不在等待处理状态，无法取消',
        'unexpected_error' => '无法登记您的请求。请稍后重试。',
        'success' => '转账已登记。如果该地址对应一个帐户，转账将在 :minutes 分钟后执行。在此之前，您可以取消转账。',
    ],
    'card' => [
        'title' => '存入我的账户',
        'description' => '存入您的帐户以在我们的平台上进行购买',
        'amount' => '贷记金额',
        'gateway' => '付款方式',
        'currentbalance' => '当前余额',
        'next_balance' => '下一个余额',
        'error' => '无法存入您的帐户。 没有可用的付款方式。 请联系支持人员。',
    ],
    'transfer_table' => [
        'title' => '转会历史',
    ],
    'admin' => [
        'transfers' => [
            'title' => '资金转账',
            'transferred_at' => '转发至',
            'subtitle' => '在此查找已进行的资金转账列表',
        ],
        'settings' => [
            'title' => '基金设置',
            'subtitle' => '管理资金插件设置，包括最小和最大金额，以及账户之间的转账。',
            'success' => '设置保存成功',
            'fields' => [
                'max_amount' => '最大金额',
                'min_amount' => '最低金额',
                'for_add_credit' => '用于增加信用',
                'for_transfer' => '对于账户之间的转账',
                'minutes_delay' => '传输延迟（分钟）',
                'minutes_delay_description' => '账户间转账时间',
                'min_invoice' => '能够进行转账的最低存款额',
                'min_invoice_description' => '添加到帐户以便能够进行转账的金额。 0 禁用',
                'authorize_between_accounts' => '允许账户之间转账',
            ],
        ],
    ],
];
