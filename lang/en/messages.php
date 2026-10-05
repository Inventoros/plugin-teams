<?php

return [
    'events' => [
        'stock' => [
            'low' => 'Low stock',
            'warehouse_low' => 'Low stock in a warehouse',
            'variant_low' => 'Low stock (variant)',
            'out' => 'Out of stock',
            'adjusted' => 'Stock adjusted',
        ],
        'order' => [
            'created' => 'Order created',
            'approved' => 'Order approved',
            'shipped' => 'Order shipped',
            'cancelled' => 'Order cancelled',
        ],
        'purchase_order' => [
            'sent' => 'Purchase order sent',
            'received' => 'Purchase order received',
        ],
        'approval' => [
            'requested' => 'Approval requested',
            'decided' => 'Approval decided',
        ],
        'return' => [
            'requested' => 'Return requested',
        ],
        'shipment' => [
            'delivered' => 'Shipment delivered',
        ],
        'import' => [
            'finished' => 'Import finished',
        ],
    ],

    'titles' => [
        'low_stock' => 'Low stock: :name',
        'out_of_stock' => 'Out of stock: :name',
        'warehouse_low_stock' => 'Low stock in :warehouse: :name',
        'adjusted' => 'Stock adjusted: :name :quantity',
        'order_created' => 'New order :number',
        'order_approved' => 'Order :number approved',
        'order_shipped' => 'Order :number shipped',
        'order_cancelled' => 'Order :number cancelled',
        'po_sent' => 'Purchase order :number sent',
        'po_received' => 'Purchase order :number received',
        'approval_requested' => 'Approval needed: :what',
        'approval_approved' => 'Approved: :what',
        'approval_rejected' => 'Rejected: :what',
        'return_requested' => 'Return :number requested',
        'shipment_delivered' => 'Order :number delivered',
        'import_completed' => ':what import finished',
        'import_failed' => ':what import failed',
    ],

    'summaries' => [
        'on_hand' => ':quantity on hand (minimum :minimum).',
        'warehouse_on_hand' => ':quantity on hand in :warehouse.',
        'adjusted' => 'On hand went from :before to :after.',
        'order' => ':customer, :total',
        'purchase_order' => ':supplier, :total',
        'return' => 'For order :order. Reason: :reason',
        'shipment' => ':carrier, tracking :tracking',
        'import_completed' => ':imported created, :updated updated.',
        'import_failed' => 'The import stopped with an error. Open Import/Export to see what happened.',
    ],

    'fields' => [
        'sku' => 'SKU',
        'on_hand' => 'On hand',
        'minimum' => 'Minimum',
        'category' => 'Category',
        'warehouse' => 'Warehouse',
        'location' => 'Location',
        'adjustment_type' => 'Type',
        'reason' => 'Reason',
        'value' => 'Value',
        'by' => 'By',
        'customer' => 'Customer',
        'total' => 'Total',
        'units' => 'Units',
        'status' => 'Status',
        'supplier' => 'Supplier',
        'expected' => 'Expected',
        'requested_by' => 'Requested by',
        'decided_by' => 'Decided by',
        'notes' => 'Notes',
        'amount' => 'Amount',
        'reference' => 'Reference',
        'order' => 'Order',
        'refund' => 'Refund',
        'carrier' => 'Carrier',
        'tracking' => 'Tracking',
        'imported' => 'Created',
        'updated' => 'Updated',
        'skipped' => 'Skipped',
        'errors' => 'Errors',
    ],

    'imports' => [
        'products' => 'Product',
        'orders' => 'Order',
        'users' => 'User',
        'other' => 'Data',
    ],

    'no_customer' => 'No customer',

    'approval_note' => 'Approve or reject this request in Inventoros.',

    'buttons' => [
        'open' => 'Open in Inventoros',
        'review' => 'Review in Inventoros',
        'log' => 'Open the delivery log',
    ],

    'digest' => [
        'title' => '{1} 1 Inventoros update|[2,*] :count Inventoros updates',
        'summary' => '{1} Digest of 1 event|[2,*] Digest of :count events',
        'hourly' => 'Hourly digest',
        'daily' => 'Daily digest',
        'more' => 'And :count more in the delivery log',
    ],

    'test' => [
        'title' => 'Inventoros is connected',
        'body' => 'Notifications from :organization will appear in this channel.',
    ],

    'errors' => [
        'channel_disabled' => 'The channel is turned off.',
    ],

    'flash' => [
        'channel_saved' => 'Channel saved.',
        'channel_deleted' => 'Channel deleted.',
        'test_queued' => 'Test message queued. Its result appears in the delivery log.',
        'rule_saved' => 'Rule saved.',
        'rule_deleted' => 'Rule deleted.',
        'resend_queued' => 'Delivery queued again.',
        'resent_many' => '{0} No failed deliveries to resend.|{1} 1 failed delivery queued again.|[2,*] :count failed deliveries queued again.',
        'not_dead' => 'Only failed deliveries can be resent.',
    ],

    'validation' => [
        'webhook_required' => 'Enter the workflow webhook URL.',
        'webhook_invalid' => 'Use the URL of a Teams workflow that starts with "When a Teams webhook request is received" (https://...environment.api.powerplatform.com/...).',
        'webhook_retired' => 'Office 365 connector webhooks are retired. Create a Teams workflow and paste its URL instead.',
        'unknown_warehouse' => 'Choose warehouses from this organization.',
        'unknown_category' => 'Choose categories from this organization.',
    ],
];
