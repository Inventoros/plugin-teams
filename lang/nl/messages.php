<?php

return [
    'events' => [
        'stock' => [
            'low' => 'Lage voorraad',
            'warehouse_low' => 'Lage voorraad in een magazijn',
            'variant_low' => 'Lage voorraad (variant)',
            'out' => 'Niet op voorraad',
            'adjusted' => 'Voorraad gecorrigeerd',
        ],
        'order' => [
            'created' => 'Order aangemaakt',
            'approved' => 'Order goedgekeurd',
            'shipped' => 'Order verzonden',
            'cancelled' => 'Order geannuleerd',
        ],
        'purchase_order' => [
            'sent' => 'Inkooporder verzonden',
            'received' => 'Inkooporder ontvangen',
        ],
        'approval' => [
            'requested' => 'Goedkeuring aangevraagd',
            'decided' => 'Goedkeuring beoordeeld',
        ],
        'return' => [
            'requested' => 'Retour aangevraagd',
        ],
        'shipment' => [
            'delivered' => 'Zending bezorgd',
        ],
        'import' => [
            'finished' => 'Import voltooid',
        ],
    ],

    'titles' => [
        'low_stock' => 'Lage voorraad: :name',
        'out_of_stock' => 'Niet op voorraad: :name',
        'warehouse_low_stock' => 'Lage voorraad in :warehouse: :name',
        'adjusted' => 'Voorraad gecorrigeerd: :name :quantity',
        'order_created' => 'Nieuwe order :number',
        'order_approved' => 'Order :number goedgekeurd',
        'order_shipped' => 'Order :number verzonden',
        'order_cancelled' => 'Order :number geannuleerd',
        'po_sent' => 'Inkooporder :number verzonden',
        'po_received' => 'Inkooporder :number ontvangen',
        'approval_requested' => 'Goedkeuring nodig: :what',
        'approval_approved' => 'Goedgekeurd: :what',
        'approval_rejected' => 'Afgewezen: :what',
        'return_requested' => 'Retour :number aangevraagd',
        'shipment_delivered' => 'Order :number bezorgd',
        'import_completed' => 'Import van :what voltooid',
        'import_failed' => 'Import van :what mislukt',
    ],

    'summaries' => [
        'on_hand' => ':quantity op voorraad (minimum :minimum).',
        'warehouse_on_hand' => ':quantity op voorraad in :warehouse.',
        'adjusted' => 'Voorraad ging van :before naar :after.',
        'order' => ':customer, :total',
        'purchase_order' => ':supplier, :total',
        'return' => 'Voor order :order. Reden: :reason',
        'shipment' => ':carrier, trackingnummer :tracking',
        'import_completed' => ':imported aangemaakt, :updated bijgewerkt.',
        'import_failed' => 'De import is gestopt door een fout. Open Import/Export om te zien wat er is gebeurd.',
    ],

    'fields' => [
        'sku' => 'SKU',
        'on_hand' => 'Op voorraad',
        'minimum' => 'Minimum',
        'category' => 'Categorie',
        'warehouse' => 'Magazijn',
        'location' => 'Locatie',
        'adjustment_type' => 'Type',
        'reason' => 'Reden',
        'value' => 'Waarde',
        'by' => 'Door',
        'customer' => 'Klant',
        'total' => 'Totaal',
        'units' => 'Eenheden',
        'status' => 'Status',
        'supplier' => 'Leverancier',
        'expected' => 'Verwacht',
        'requested_by' => 'Aangevraagd door',
        'decided_by' => 'Beoordeeld door',
        'notes' => 'Notities',
        'amount' => 'Bedrag',
        'reference' => 'Referentie',
        'order' => 'Order',
        'refund' => 'Terugbetaling',
        'carrier' => 'Vervoerder',
        'tracking' => 'Tracking',
        'imported' => 'Aangemaakt',
        'updated' => 'Bijgewerkt',
        'skipped' => 'Overgeslagen',
        'errors' => 'Fouten',
    ],

    'imports' => [
        'products' => 'producten',
        'orders' => 'orders',
        'users' => 'gebruikers',
        'other' => 'gegevens',
    ],

    'no_customer' => 'Geen klant',

    'approval_note' => 'Keur dit verzoek goed of wijs het af in Inventoros.',

    'buttons' => [
        'open' => 'Openen in Inventoros',
        'review' => 'Bekijken in Inventoros',
        'log' => 'Verzendlogboek openen',
    ],

    'digest' => [
        'title' => '{1} 1 Inventoros-update|[2,*] :count Inventoros-updates',
        'summary' => '{1} Samenvatting van 1 gebeurtenis|[2,*] Samenvatting van :count gebeurtenissen',
        'hourly' => 'Samenvatting per uur',
        'daily' => 'Dagelijkse samenvatting',
        'more' => 'En nog :count in het verzendlogboek',
    ],

    'test' => [
        'title' => 'Inventoros is gekoppeld',
        'body' => 'Meldingen van :organization verschijnen in dit kanaal.',
    ],

    'errors' => [
        'channel_disabled' => 'Het kanaal is uitgeschakeld.',
    ],

    'flash' => [
        'channel_saved' => 'Kanaal opgeslagen.',
        'channel_deleted' => 'Kanaal verwijderd.',
        'test_queued' => 'Testbericht in de wachtrij geplaatst. Het resultaat verschijnt in het verzendlogboek.',
        'rule_saved' => 'Regel opgeslagen.',
        'rule_deleted' => 'Regel verwijderd.',
        'resend_queued' => 'Verzending opnieuw in de wachtrij geplaatst.',
        'resent_many' => '{0} Geen mislukte verzendingen om opnieuw te versturen.|{1} 1 mislukte verzending opnieuw in de wachtrij geplaatst.|[2,*] :count mislukte verzendingen opnieuw in de wachtrij geplaatst.',
        'not_dead' => 'Alleen mislukte verzendingen kunnen opnieuw worden verstuurd.',
    ],

    'validation' => [
        'webhook_required' => 'Voer de webhook-URL van de werkstroom in.',
        'webhook_invalid' => 'Gebruik de URL van een Teams-werkstroom die begint met de trigger "When a Teams webhook request is received" (https://...environment.api.powerplatform.com/...).',
        'webhook_retired' => 'Webhooks van Office 365-connectors zijn uitgefaseerd. Maak in plaats daarvan een Teams-werkstroom en plak de URL daarvan.',
        'unknown_warehouse' => 'Kies magazijnen uit deze organisatie.',
        'unknown_category' => 'Kies categorieën uit deze organisatie.',
    ],
];
