<?php

/*
 * This file is part of the CLIENTXCMS project.
 * This file is the property of the CLIENTXCMS association. Any unauthorized use, reproduction, or download is prohibited.
 * For more information, please consult our support: clientxcms.com/client/support.
 * Year: 2024
 */
return [
    'transfer_title' => 'Geld overmaken',
    'credit_title' => 'Kredietfondsen',
    'invoice' => [
        'add_credit' => 'Toevoeging van :amount-credits',
    ],
    'recipient' => 'Ontvanger',
    'transfer' => [
        'not_enough_funds' => 'U beschikt niet over voldoende saldo om deze overschrijving uit te voeren',
        'max_amount' => 'Het maximale overdrachtsbedrag is :amount',
        'min_amount' => 'Het minimale overdrachtsbedrag is :amount',
        'already_pending' => 'Er is al een overdracht in behandeling. Wacht alstublieft voordat u er nog een doet',
        'min_invoice' => 'U moet minimaal :amount aan uw account toevoegen om een overboeking uit te voeren',
        'title' => 'Geld overmaken',
        'description' => 'Geld overboeken tussen twee rekeningen',
        'recipient' => 'E-mailadres van het account van de ontvanger',
        'btn' => 'Overdracht',
        'cancel' => 'De overdracht is geannuleerd',
        'not_cancellable' => 'Deze overdracht is niet meer in behandeling en kan niet meer worden geannuleerd',
        'unexpected_error' => 'Uw aanvraag kon niet worden geregistreerd. Probeer het over enkele ogenblikken opnieuw.',
        'success' => 'Overdracht geregistreerd. Deze vertrekt over :minutes minuten als er een account bij dit adres hoort. Tot die tijd kunt u de overdracht annuleren.',
    ],
    'card' => [
        'title' => 'Crediteer mijn account',
        'description' => 'Crediteer uw account om aankopen te doen op ons platform',
        'amount' => 'Te crediteren bedrag',
        'gateway' => 'Betalingsmethode',
        'currentbalance' => 'Huidig saldo',
        'next_balance' => 'Volgend saldo',
        'error' => 'Kan uw account niet crediteren. Er is geen betaalmethode beschikbaar. Neem contact op met de ondersteuning.',
    ],
    'transfer_table' => [
        'title' => 'Overdrachtsgeschiedenis',
    ],
    'admin' => [
        'transfers' => [
            'title' => 'Fondsoverdrachten',
            'transferred_at' => 'Doorverbinden naar',
            'subtitle' => 'Hier vindt u de lijst met uitgevoerde geldoverboekingen',
        ],
        'settings' => [
            'title' => 'Fondsinstellingen',
            'subtitle' => 'Beheer de instellingen van de Funds-plug-in, inclusief minimum- en maximumbedragen, evenals overboekingen tussen accounts.',
            'success' => 'Instellingen succesvol opgeslagen',
            'fields' => [
                'max_amount' => 'Maximaal bedrag',
                'min_amount' => 'Minimumbedrag',
                'for_add_credit' => 'Voor het toevoegen van tegoed',
                'for_transfer' => 'Voor overschrijvingen tussen rekeningen',
                'minutes_delay' => 'Overdrachtvertraging (in minuten)',
                'minutes_delay_description' => 'Overdrachtstijd tussen accounts',
                'min_invoice' => 'Minimale storting om een overboeking te kunnen doen',
                'min_invoice_description' => 'Bedrag dat aan de rekening wordt toegevoegd om een overschrijving te kunnen doen. 0 om uit te schakelen',
                'authorize_between_accounts' => 'Overdrachten tussen accounts toestaan',
            ],
        ],
    ],
];
