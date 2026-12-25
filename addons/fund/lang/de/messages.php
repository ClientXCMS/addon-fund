<?php

/*
 * This file is part of the CLIENTXCMS project.
 * This file is the property of the CLIENTXCMS association. Any unauthorized use, reproduction, or download is prohibited.
 * For more information, please consult our support: clientxcms.com/client/support.
 * Year: 2024
 */
return [
    'transfer_title' => 'Geld überweisen',
    'credit_title' => 'Kreditmittel',
    'invoice' => [
        'add_credit' => 'Hinzufügung von :amount Credits',
    ],
    'recipient' => 'Empfänger',
    'transfer' => [
        'not_enough_funds' => 'Ihr Guthaben reicht für diese Überweisung nicht aus',
        'max_amount' => 'Der maximale Überweisungsbetrag beträgt :amount',
        'min_amount' => 'Der Mindestüberweisungsbetrag beträgt :amount',
        'already_pending' => 'Eine Übertragung steht bereits aus. Bitte warten Sie, bevor Sie einen weiteren Vorgang ausführen',
        'min_invoice' => 'Sie müssen Ihrem Konto mindestens :amount hinzufügen, um eine Überweisung durchzuführen',
        'title' => 'Geld überweisen',
        'description' => 'Überweisen Sie Geld zwischen zwei Konten',
        'recipient' => 'E-Mail des Empfängerkontos',
        'btn' => 'Übertragung',
        'cancel' => 'Die Übertragung wurde abgebrochen',
        'not_cancellable' => 'Diese Überweisung steht nicht mehr aus und kann nicht mehr abgebrochen werden',
        'unexpected_error' => 'Ihre Anfrage konnte nicht erfasst werden. Bitte versuchen Sie es in Kürze erneut.',
        'success' => 'Überweisung erfasst. Sie wird in :minutes Minuten ausgeführt, wenn ein Konto zu dieser Adresse gehört. Bis dahin können Sie sie abbrechen.',
    ],
    'card' => [
        'title' => 'Gutschrift auf meinem Konto',
        'description' => 'Guthaben auf Ihrem Konto, um Einkäufe auf unserer Plattform zu tätigen',
        'amount' => 'Anzurechnender Betrag',
        'gateway' => 'Zahlungsmethode',
        'currentbalance' => 'Aktueller Kontostand',
        'next_balance' => 'Nächstes Guthaben',
        'error' => 'Die Gutschrift auf Ihr Konto ist nicht möglich. Es ist keine Zahlungsmethode verfügbar. Bitte wenden Sie sich an den Support.',
    ],
    'transfer_table' => [
        'title' => 'Übertragungshistorie',
    ],
    'admin' => [
        'transfers' => [
            'title' => 'Geldtransfers',
            'transferred_at' => 'Übertragung an',
            'subtitle' => 'Hier finden Sie die Liste der durchgeführten Geldtransfers',
        ],
        'settings' => [
            'title' => 'Fondseinstellungen',
            'subtitle' => 'Einstellungen des Plugins „Guthaben“ verwalten, einschließlich Mindest- und Höchstbeträge sowie Überweisungen zwischen Konten.',
            'success' => 'Einstellungen erfolgreich gespeichert',
            'fields' => [
                'max_amount' => 'Höchstbetrag',
                'min_amount' => 'Mindestbetrag',
                'for_add_credit' => 'Zum Hinzufügen von Guthaben',
                'for_transfer' => 'Für Überweisungen zwischen Konten',
                'minutes_delay' => 'Übertragungsverzögerung (in Minuten)',
                'minutes_delay_description' => 'Übertragungszeit zwischen Konten',
                'min_invoice' => 'Mindesteinzahlung, um eine Überweisung durchführen zu können',
                'min_invoice_description' => 'Dem Konto hinzugefügter Betrag, um eine Überweisung durchführen zu können. 0 zum Deaktivieren',
                'authorize_between_accounts' => 'Überweisungen zwischen Konten zulassen',
            ],
        ],
    ],
];
