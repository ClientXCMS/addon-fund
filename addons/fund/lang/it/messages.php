<?php

/*
 * This file is part of the CLIENTXCMS project.
 * This file is the property of the CLIENTXCMS association. Any unauthorized use, reproduction, or download is prohibited.
 * For more information, please consult our support: clientxcms.com/client/support.
 * Year: 2024
 */
return [
    'transfer_title' => 'Trasferire fondi',
    'credit_title' => 'Fondi di credito',
    'invoice' => [
        'add_credit' => 'Aggiunta di :amount crediti',
    ],
    'recipient' => 'Destinatario',
    'transfer' => [
        'not_enough_funds' => 'Non disponi di fondi sufficienti per effettuare questo trasferimento',
        'max_amount' => 'L\'importo massimo del trasferimento è :amount',
        'min_amount' => 'L\'importo minimo del trasferimento è :amount',
        'already_pending' => 'Un trasferimento è già in corso. Si prega di attendere prima di farne un altro',
        'min_invoice' => 'Devi aggiungere almeno :amount al tuo account per effettuare un trasferimento',
        'title' => 'Trasferire fondi',
        'description' => 'Trasferisci fondi tra due conti',
        'recipient' => 'E-mail dell\'account del destinatario',
        'btn' => 'Trasferimento',
        'cancel' => 'Il trasferimento è stato annullato',
        'not_cancellable' => 'Questo trasferimento non è più in attesa e non può più essere annullato',
        'unexpected_error' => 'Non è stato possibile registrare la richiesta. Riprova tra qualche istante.',
        'success' => 'Trasferimento registrato. Parte tra :minutes minuti se un account corrisponde a questo indirizzo. Fino ad allora puoi annullarlo.',
    ],
    'card' => [
        'title' => 'Accredita il mio conto',
        'description' => 'Accredita il tuo account per effettuare acquisti sulla nostra piattaforma',
        'amount' => 'Importo da accreditare',
        'gateway' => 'Metodo di pagamento',
        'currentbalance' => 'Saldo corrente',
        'next_balance' => 'Prossimo saldo',
        'error' => 'Impossibile accreditare il tuo conto. Nessun metodo di pagamento è disponibile. Si prega di contattare l\'assistenza.',
    ],
    'transfer_table' => [
        'title' => 'Cronologia trasferimenti',
    ],
    'admin' => [
        'transfers' => [
            'title' => 'Trasferimenti di fondi',
            'transferred_at' => 'Trasferimento a',
            'subtitle' => 'Trova qui l\'elenco dei trasferimenti di fondi effettuati',
        ],
        'settings' => [
            'title' => 'Impostazioni del fondo',
            'subtitle' => 'Impostazioni del plug-in Gestisci fondi, inclusi importi minimi e massimi, nonché trasferimenti tra conti.',
            'success' => 'Impostazioni salvate con successo',
            'fields' => [
                'max_amount' => 'Importo massimo',
                'min_amount' => 'Importo minimo',
                'for_add_credit' => 'Per aggiungere credito',
                'for_transfer' => 'Per i trasferimenti tra conti',
                'minutes_delay' => 'Ritardo nel trasferimento (in minuti)',
                'minutes_delay_description' => 'Tempo di trasferimento tra conti',
                'min_invoice' => 'Deposito minimo per poter effettuare un bonifico',
                'min_invoice_description' => 'Importo aggiunto sul conto per poter effettuare un bonifico. 0 per disabilitare',
                'authorize_between_accounts' => 'Consenti trasferimenti tra conti',
            ],
        ],
    ],
];
