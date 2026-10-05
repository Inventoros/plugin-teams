<?php

return [
    'events' => [
        'stock' => [
            'low' => 'Stock bajo',
            'warehouse_low' => 'Stock bajo en un almacén',
            'variant_low' => 'Stock bajo (variante)',
            'out' => 'Sin stock',
            'adjusted' => 'Stock ajustado',
        ],
        'order' => [
            'created' => 'Pedido creado',
            'approved' => 'Pedido aprobado',
            'shipped' => 'Pedido enviado',
            'cancelled' => 'Pedido cancelado',
        ],
        'purchase_order' => [
            'sent' => 'Orden de compra enviada',
            'received' => 'Orden de compra recibida',
        ],
        'approval' => [
            'requested' => 'Aprobación solicitada',
            'decided' => 'Aprobación resuelta',
        ],
        'return' => [
            'requested' => 'Devolución solicitada',
        ],
        'shipment' => [
            'delivered' => 'Envío entregado',
        ],
        'import' => [
            'finished' => 'Importación finalizada',
        ],
    ],

    'titles' => [
        'low_stock' => 'Stock bajo: :name',
        'out_of_stock' => 'Sin stock: :name',
        'warehouse_low_stock' => 'Stock bajo en :warehouse: :name',
        'adjusted' => 'Stock ajustado: :name :quantity',
        'order_created' => 'Nuevo pedido :number',
        'order_approved' => 'Pedido :number aprobado',
        'order_shipped' => 'Pedido :number enviado',
        'order_cancelled' => 'Pedido :number cancelado',
        'po_sent' => 'Orden de compra :number enviada',
        'po_received' => 'Orden de compra :number recibida',
        'approval_requested' => 'Aprobación necesaria: :what',
        'approval_approved' => 'Aprobado: :what',
        'approval_rejected' => 'Rechazado: :what',
        'return_requested' => 'Devolución :number solicitada',
        'shipment_delivered' => 'Pedido :number entregado',
        'import_completed' => 'Importación de :what finalizada',
        'import_failed' => 'Importación de :what fallida',
    ],

    'summaries' => [
        'on_hand' => ':quantity en existencia (mínimo :minimum).',
        'warehouse_on_hand' => ':quantity en existencia en :warehouse.',
        'adjusted' => 'Las existencias pasaron de :before a :after.',
        'order' => ':customer, :total',
        'purchase_order' => ':supplier, :total',
        'return' => 'Para el pedido :order. Motivo: :reason',
        'shipment' => ':carrier, seguimiento :tracking',
        'import_completed' => ':imported creados, :updated actualizados.',
        'import_failed' => 'La importación se detuvo por un error. Abra Importar/Exportar para ver qué ocurrió.',
    ],

    'fields' => [
        'sku' => 'SKU',
        'on_hand' => 'En existencia',
        'minimum' => 'Mínimo',
        'category' => 'Categoría',
        'warehouse' => 'Almacén',
        'location' => 'Ubicación',
        'adjustment_type' => 'Tipo',
        'reason' => 'Motivo',
        'value' => 'Valor',
        'by' => 'Por',
        'customer' => 'Cliente',
        'total' => 'Total',
        'units' => 'Unidades',
        'status' => 'Estado',
        'supplier' => 'Proveedor',
        'expected' => 'Prevista',
        'requested_by' => 'Solicitado por',
        'decided_by' => 'Resuelto por',
        'notes' => 'Notas',
        'amount' => 'Importe',
        'reference' => 'Referencia',
        'order' => 'Pedido',
        'refund' => 'Reembolso',
        'carrier' => 'Transportista',
        'tracking' => 'Seguimiento',
        'imported' => 'Creados',
        'updated' => 'Actualizados',
        'skipped' => 'Omitidos',
        'errors' => 'Errores',
    ],

    'imports' => [
        'products' => 'productos',
        'orders' => 'pedidos',
        'users' => 'usuarios',
        'other' => 'datos',
    ],

    'no_customer' => 'Sin cliente',

    'approval_note' => 'Aprueba o rechaza esta solicitud en Inventoros.',

    'buttons' => [
        'open' => 'Abrir en Inventoros',
        'review' => 'Revisar en Inventoros',
        'log' => 'Abrir el registro de entregas',
    ],

    'digest' => [
        'title' => '{1} 1 actualización de Inventoros|[2,*] :count actualizaciones de Inventoros',
        'summary' => '{1} Resumen de 1 evento|[2,*] Resumen de :count eventos',
        'hourly' => 'Resumen cada hora',
        'daily' => 'Resumen diario',
        'more' => 'Y :count más en el registro de envíos',
    ],

    'test' => [
        'title' => 'Inventoros está conectado',
        'body' => 'Las notificaciones de :organization aparecerán en este canal.',
    ],

    'errors' => [
        'channel_disabled' => 'El canal está desactivado.',
    ],

    'flash' => [
        'channel_saved' => 'Canal guardado.',
        'channel_deleted' => 'Canal eliminado.',
        'test_queued' => 'Mensaje de prueba en cola. Su resultado aparecerá en el registro de envíos.',
        'rule_saved' => 'Regla guardada.',
        'rule_deleted' => 'Regla eliminada.',
        'resend_queued' => 'Envío puesto de nuevo en cola.',
        'resent_many' => '{0} No hay envíos fallidos para reenviar.|{1} 1 envío fallido puesto de nuevo en cola.|[2,*] :count envíos fallidos puestos de nuevo en cola.',
        'not_dead' => 'Solo se pueden reenviar los envíos fallidos.',
    ],

    'validation' => [
        'webhook_required' => 'Introduce la URL del webhook del flujo de trabajo.',
        'webhook_invalid' => 'Usa la URL de un flujo de trabajo de Teams que empiece con el desencadenador "When a Teams webhook request is received" (https://...environment.api.powerplatform.com/...).',
        'webhook_retired' => 'Los webhooks de conectores de Office 365 se han retirado. Crea un flujo de trabajo de Teams y pega su URL en su lugar.',
        'unknown_warehouse' => 'Elija almacenes de esta organización.',
        'unknown_category' => 'Elija categorías de esta organización.',
    ],
];
