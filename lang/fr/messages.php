<?php

return [
    'events' => [
        'stock' => [
            'low' => 'Stock faible',
            'warehouse_low' => 'Stock faible dans un entrepôt',
            'variant_low' => 'Stock faible (variante)',
            'out' => 'Rupture de stock',
            'adjusted' => 'Stock ajusté',
        ],
        'order' => [
            'created' => 'Commande créée',
            'approved' => 'Commande approuvée',
            'shipped' => 'Commande expédiée',
            'cancelled' => 'Commande annulée',
        ],
        'purchase_order' => [
            'sent' => 'Bon de commande envoyé',
            'received' => 'Bon de commande reçu',
        ],
        'approval' => [
            'requested' => 'Approbation demandée',
            'decided' => 'Approbation tranchée',
        ],
        'return' => [
            'requested' => 'Retour demandé',
        ],
        'shipment' => [
            'delivered' => 'Envoi livré',
        ],
        'import' => [
            'finished' => 'Importation terminée',
        ],
    ],

    'titles' => [
        'low_stock' => 'Stock faible : :name',
        'out_of_stock' => 'Rupture de stock : :name',
        'warehouse_low_stock' => 'Stock faible dans :warehouse : :name',
        'adjusted' => 'Stock ajusté : :name :quantity',
        'order_created' => 'Nouvelle commande :number',
        'order_approved' => 'Commande :number approuvée',
        'order_shipped' => 'Commande :number expédiée',
        'order_cancelled' => 'Commande :number annulée',
        'po_sent' => 'Bon de commande :number envoyé',
        'po_received' => 'Bon de commande :number reçu',
        'approval_requested' => 'Approbation requise : :what',
        'approval_approved' => 'Approuvé : :what',
        'approval_rejected' => 'Refusé : :what',
        'return_requested' => 'Retour :number demandé',
        'shipment_delivered' => 'Commande :number livrée',
        'import_completed' => 'Importation :what terminée',
        'import_failed' => 'Échec de l\'importation :what',
    ],

    'summaries' => [
        'on_hand' => ':quantity en stock (minimum :minimum).',
        'warehouse_on_hand' => ':quantity en stock dans :warehouse.',
        'adjusted' => 'Le stock est passé de :before à :after.',
        'order' => ':customer, :total',
        'purchase_order' => ':supplier, :total',
        'return' => 'Pour la commande :order. Motif : :reason',
        'shipment' => ':carrier, suivi :tracking',
        'import_completed' => ':imported créés, :updated mis à jour.',
        'import_failed' => 'L\'importation s\'est arrêtée sur une erreur. Ouvrez Import/Export pour voir ce qui s\'est passé.',
    ],

    'fields' => [
        'sku' => 'SKU',
        'on_hand' => 'En stock',
        'minimum' => 'Minimum',
        'category' => 'Catégorie',
        'warehouse' => 'Entrepôt',
        'location' => 'Emplacement',
        'adjustment_type' => 'Type',
        'reason' => 'Motif',
        'value' => 'Valeur',
        'by' => 'Par',
        'customer' => 'Client',
        'total' => 'Total',
        'units' => 'Unités',
        'status' => 'Statut',
        'supplier' => 'Fournisseur',
        'expected' => 'Prévu',
        'requested_by' => 'Demandé par',
        'decided_by' => 'Décidé par',
        'notes' => 'Notes',
        'amount' => 'Montant',
        'reference' => 'Référence',
        'order' => 'Commande',
        'refund' => 'Remboursement',
        'carrier' => 'Transporteur',
        'tracking' => 'Suivi',
        'imported' => 'Créés',
        'updated' => 'Mis à jour',
        'skipped' => 'Ignorés',
        'errors' => 'Erreurs',
    ],

    'imports' => [
        'products' => 'des produits',
        'orders' => 'des commandes',
        'users' => 'des utilisateurs',
        'other' => 'des données',
    ],

    'no_customer' => 'Aucun client',

    'approval_note' => 'Approuvez ou refusez cette demande dans Inventoros.',

    'buttons' => [
        'open' => 'Ouvrir dans Inventoros',
        'review' => 'Examiner dans Inventoros',
        'log' => 'Ouvrir le journal des envois',
    ],

    'digest' => [
        'title' => '{1} 1 mise à jour Inventoros|[2,*] :count mises à jour Inventoros',
        'summary' => '{1} Résumé de 1 événement|[2,*] Résumé de :count événements',
        'hourly' => 'Résumé horaire',
        'daily' => 'Résumé quotidien',
        'more' => 'Et :count de plus dans le journal d\'envoi',
    ],

    'test' => [
        'title' => 'Inventoros est connecté',
        'body' => 'Les notifications de :organization apparaîtront dans ce canal.',
    ],

    'errors' => [
        'channel_disabled' => 'Le canal est désactivé.',
    ],

    'flash' => [
        'channel_saved' => 'Canal enregistré.',
        'channel_deleted' => 'Canal supprimé.',
        'test_queued' => 'Message de test mis en file d\'attente. Son résultat apparaîtra dans le journal d\'envoi.',
        'rule_saved' => 'Règle enregistrée.',
        'rule_deleted' => 'Règle supprimée.',
        'resend_queued' => 'Envoi remis en file d\'attente.',
        'resent_many' => '{0} Aucun envoi en échec à renvoyer.|{1} 1 envoi en échec remis en file d\'attente.|[2,*] :count envois en échec remis en file d\'attente.',
        'not_dead' => 'Seuls les envois en échec peuvent être renvoyés.',
    ],

    'validation' => [
        'webhook_required' => 'Saisissez l\'URL du webhook du workflow.',
        'webhook_invalid' => 'Utilisez l\'URL d\'un workflow Teams qui commence par le déclencheur "When a Teams webhook request is received" (https://...environment.api.powerplatform.com/...).',
        'webhook_retired' => 'Les webhooks des connecteurs Office 365 ont été retirés. Créez un workflow Teams et collez plutôt son URL.',
        'unknown_warehouse' => 'Choisissez des entrepôts de cette organisation.',
        'unknown_category' => 'Choisissez des catégories de cette organisation.',
    ],
];
