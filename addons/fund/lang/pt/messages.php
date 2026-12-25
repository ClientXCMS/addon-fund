<?php

/*
 * This file is part of the CLIENTXCMS project.
 * This file is the property of the CLIENTXCMS association. Any unauthorized use, reproduction, or download is prohibited.
 * For more information, please consult our support: clientxcms.com/client/support.
 * Year: 2024
 */
return [
    'transfer_title' => 'Transferir fundos',
    'credit_title' => 'Fundos de crédito',
    'invoice' => [
        'add_credit' => 'Adição de créditos :amount',
    ],
    'recipient' => 'Destinatário',
    'transfer' => [
        'not_enough_funds' => 'Você não tem fundos suficientes para fazer esta transferência',
        'max_amount' => 'O valor máximo de transferência é :amount',
        'min_amount' => 'O valor mínimo de transferência é :amount',
        'already_pending' => 'Uma transferência já está pendente. Por favor, espere antes de fazer outro',
        'min_invoice' => 'Você deve adicionar pelo menos :amount à sua conta para fazer uma transferência',
        'title' => 'Transferir fundos',
        'description' => 'Transferir fundos entre duas contas',
        'recipient' => 'Email da conta do destinatário',
        'btn' => 'Transferência',
        'cancel' => 'A transferência foi cancelada',
        'not_cancellable' => 'Esta transferência já não está pendente e não pode ser cancelada',
        'unexpected_error' => 'Não foi possível registar o seu pedido. Tente novamente dentro de instantes.',
        'success' => 'Transferência registada. Sai dentro de :minutes minutos se uma conta corresponder a este endereço. Até lá, pode cancelá-la.',
    ],
    'card' => [
        'title' => 'Creditar minha conta',
        'description' => 'Credite sua conta para fazer compras em nossa plataforma',
        'amount' => 'Valor a ser creditado',
        'gateway' => 'Forma de pagamento',
        'currentbalance' => 'Saldo atual',
        'next_balance' => 'Próximo saldo',
        'error' => 'Não é possível creditar sua conta. Nenhum método de pagamento está disponível. Entre em contato com o suporte.',
    ],
    'transfer_table' => [
        'title' => 'Histórico de transferências',
    ],
    'admin' => [
        'transfers' => [
            'title' => 'Transferências de fundos',
            'transferred_at' => 'Transferência para',
            'subtitle' => 'Encontre aqui a lista de transferências de fundos realizadas',
        ],
        'settings' => [
            'title' => 'Configurações de fundos',
            'subtitle' => 'Gerencie as configurações do plugin de fundos, incluindo valores mínimos e máximos, bem como transferências entre contas.',
            'success' => 'Configurações salvas com sucesso',
            'fields' => [
                'max_amount' => 'Montante máximo',
                'min_amount' => 'Montante mínimo',
                'for_add_credit' => 'Para adicionar crédito',
                'for_transfer' => 'Para transferências entre contas',
                'minutes_delay' => 'Atraso na transferência (em minutos)',
                'minutes_delay_description' => 'Tempo de transferência entre contas',
                'min_invoice' => 'Depósito mínimo para poder fazer uma transferência',
                'min_invoice_description' => 'Valor adicionado à conta para poder fazer uma transferência. 0 para desabilitar',
                'authorize_between_accounts' => 'Permitir transferências entre contas',
            ],
        ],
    ],
];
