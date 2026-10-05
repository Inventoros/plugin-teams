<?php

return [
    'events' => [
        'stock' => [
            'low' => 'Niedriger Bestand',
            'warehouse_low' => 'Niedriger Bestand in einem Lager',
            'variant_low' => 'Niedriger Bestand (Variante)',
            'out' => 'Nicht vorrätig',
            'adjusted' => 'Bestand korrigiert',
        ],
        'order' => [
            'created' => 'Auftrag erstellt',
            'approved' => 'Auftrag genehmigt',
            'shipped' => 'Auftrag versendet',
            'cancelled' => 'Auftrag storniert',
        ],
        'purchase_order' => [
            'sent' => 'Bestellung gesendet',
            'received' => 'Bestellung eingegangen',
        ],
        'approval' => [
            'requested' => 'Genehmigung angefordert',
            'decided' => 'Genehmigung entschieden',
        ],
        'return' => [
            'requested' => 'Retoure angefordert',
        ],
        'shipment' => [
            'delivered' => 'Sendung zugestellt',
        ],
        'import' => [
            'finished' => 'Import abgeschlossen',
        ],
    ],

    'titles' => [
        'low_stock' => 'Niedriger Bestand: :name',
        'out_of_stock' => 'Nicht vorrätig: :name',
        'warehouse_low_stock' => 'Niedriger Bestand in :warehouse: :name',
        'adjusted' => 'Bestand korrigiert: :name :quantity',
        'order_created' => 'Neuer Auftrag :number',
        'order_approved' => 'Auftrag :number genehmigt',
        'order_shipped' => 'Auftrag :number versendet',
        'order_cancelled' => 'Auftrag :number storniert',
        'po_sent' => 'Bestellung :number gesendet',
        'po_received' => 'Bestellung :number eingegangen',
        'approval_requested' => 'Genehmigung erforderlich: :what',
        'approval_approved' => 'Genehmigt: :what',
        'approval_rejected' => 'Abgelehnt: :what',
        'return_requested' => 'Retoure :number angefordert',
        'shipment_delivered' => 'Auftrag :number zugestellt',
        'import_completed' => ':what-Import abgeschlossen',
        'import_failed' => ':what-Import fehlgeschlagen',
    ],

    'summaries' => [
        'on_hand' => ':quantity vorrätig (Minimum :minimum).',
        'warehouse_on_hand' => ':quantity vorrätig in :warehouse.',
        'adjusted' => 'Bestand von :before auf :after geändert.',
        'order' => ':customer, :total',
        'purchase_order' => ':supplier, :total',
        'return' => 'Für Auftrag :order. Grund: :reason',
        'shipment' => ':carrier, Sendungsnummer :tracking',
        'import_completed' => ':imported erstellt, :updated aktualisiert.',
        'import_failed' => 'Der Import wurde mit einem Fehler abgebrochen. Öffnen Sie Import/Export, um Details zu sehen.',
    ],

    'fields' => [
        'sku' => 'SKU',
        'on_hand' => 'Vorrätig',
        'minimum' => 'Minimum',
        'category' => 'Kategorie',
        'warehouse' => 'Lager',
        'location' => 'Lagerplatz',
        'adjustment_type' => 'Typ',
        'reason' => 'Grund',
        'value' => 'Wert',
        'by' => 'Von',
        'customer' => 'Kunde',
        'total' => 'Summe',
        'units' => 'Einheiten',
        'status' => 'Status',
        'supplier' => 'Lieferant',
        'expected' => 'Erwartet',
        'requested_by' => 'Angefordert von',
        'decided_by' => 'Entschieden von',
        'notes' => 'Notizen',
        'amount' => 'Betrag',
        'reference' => 'Referenz',
        'order' => 'Auftrag',
        'refund' => 'Erstattung',
        'carrier' => 'Versanddienstleister',
        'tracking' => 'Sendungsverfolgung',
        'imported' => 'Erstellt',
        'updated' => 'Aktualisiert',
        'skipped' => 'Übersprungen',
        'errors' => 'Fehler',
    ],

    'imports' => [
        'products' => 'Produkt',
        'orders' => 'Auftrags',
        'users' => 'Benutzer',
        'other' => 'Daten',
    ],

    'no_customer' => 'Kein Kunde',

    'approval_note' => 'Genehmigen oder lehnen Sie diese Anfrage in Inventoros ab.',

    'buttons' => [
        'open' => 'In Inventoros öffnen',
        'review' => 'In Inventoros prüfen',
        'log' => 'Zustellprotokoll öffnen',
    ],

    'digest' => [
        'title' => '{1} 1 Inventoros-Update|[2,*] :count Inventoros-Updates',
        'summary' => '{1} Zusammenfassung von 1 Ereignis|[2,*] Zusammenfassung von :count Ereignissen',
        'hourly' => 'Stündliche Zusammenfassung',
        'daily' => 'Tägliche Zusammenfassung',
        'more' => 'Und :count weitere im Zustellprotokoll',
    ],

    'test' => [
        'title' => 'Inventoros ist verbunden',
        'body' => 'Benachrichtigungen von :organization erscheinen in diesem Kanal.',
    ],

    'errors' => [
        'channel_disabled' => 'Der Kanal ist ausgeschaltet.',
    ],

    'flash' => [
        'channel_saved' => 'Kanal gespeichert.',
        'channel_deleted' => 'Kanal gelöscht.',
        'test_queued' => 'Testnachricht in die Warteschlange gestellt. Das Ergebnis erscheint im Zustellprotokoll.',
        'rule_saved' => 'Regel gespeichert.',
        'rule_deleted' => 'Regel gelöscht.',
        'resend_queued' => 'Zustellung erneut in die Warteschlange gestellt.',
        'resent_many' => '{0} Keine fehlgeschlagenen Zustellungen zum erneuten Senden.|{1} 1 fehlgeschlagene Zustellung erneut in die Warteschlange gestellt.|[2,*] :count fehlgeschlagene Zustellungen erneut in die Warteschlange gestellt.',
        'not_dead' => 'Nur fehlgeschlagene Zustellungen können erneut gesendet werden.',
    ],

    'validation' => [
        'webhook_required' => 'Geben Sie die Webhook-URL des Workflows ein.',
        'webhook_invalid' => 'Verwenden Sie die URL eines Teams-Workflows mit dem Trigger "When a Teams webhook request is received" (https://...environment.api.powerplatform.com/...).',
        'webhook_retired' => 'Webhooks über Office 365-Connectors wurden eingestellt. Erstellen Sie stattdessen einen Teams-Workflow und fügen Sie dessen URL ein.',
        'unknown_warehouse' => 'Wählen Sie Lager aus dieser Organisation.',
        'unknown_category' => 'Wählen Sie Kategorien aus dieser Organisation.',
    ],
];
