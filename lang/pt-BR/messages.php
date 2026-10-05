<?php

return [
    'events' => [
        'stock' => [
            'low' => 'Estoque baixo',
            'warehouse_low' => 'Estoque baixo em um depósito',
            'variant_low' => 'Estoque baixo (variante)',
            'out' => 'Sem estoque',
            'adjusted' => 'Estoque ajustado',
        ],
        'order' => [
            'created' => 'Pedido criado',
            'approved' => 'Pedido aprovado',
            'shipped' => 'Pedido enviado',
            'cancelled' => 'Pedido cancelado',
        ],
        'purchase_order' => [
            'sent' => 'Pedido de compra enviado',
            'received' => 'Pedido de compra recebido',
        ],
        'approval' => [
            'requested' => 'Aprovação solicitada',
            'decided' => 'Aprovação decidida',
        ],
        'return' => [
            'requested' => 'Devolução solicitada',
        ],
        'shipment' => [
            'delivered' => 'Remessa entregue',
        ],
        'import' => [
            'finished' => 'Importação concluída',
        ],
    ],

    'titles' => [
        'low_stock' => 'Estoque baixo: :name',
        'out_of_stock' => 'Sem estoque: :name',
        'warehouse_low_stock' => 'Estoque baixo em :warehouse: :name',
        'adjusted' => 'Estoque ajustado: :name :quantity',
        'order_created' => 'Novo pedido :number',
        'order_approved' => 'Pedido :number aprovado',
        'order_shipped' => 'Pedido :number enviado',
        'order_cancelled' => 'Pedido :number cancelado',
        'po_sent' => 'Pedido de compra :number enviado',
        'po_received' => 'Pedido de compra :number recebido',
        'approval_requested' => 'Aprovação necessária: :what',
        'approval_approved' => 'Aprovado: :what',
        'approval_rejected' => 'Rejeitado: :what',
        'return_requested' => 'Devolução :number solicitada',
        'shipment_delivered' => 'Pedido :number entregue',
        'import_completed' => 'Importação de :what concluída',
        'import_failed' => 'Falha na importação de :what',
    ],

    'summaries' => [
        'on_hand' => ':quantity em estoque (mínimo :minimum).',
        'warehouse_on_hand' => ':quantity em estoque em :warehouse.',
        'adjusted' => 'O estoque passou de :before para :after.',
        'order' => ':customer, :total',
        'purchase_order' => ':supplier, :total',
        'return' => 'Do pedido :order. Motivo: :reason',
        'shipment' => ':carrier, rastreio :tracking',
        'import_completed' => ':imported criados, :updated atualizados.',
        'import_failed' => 'A importação parou com um erro. Abra Importar/Exportar para ver o que aconteceu.',
    ],

    'fields' => [
        'sku' => 'SKU',
        'on_hand' => 'Em estoque',
        'minimum' => 'Mínimo',
        'category' => 'Categoria',
        'warehouse' => 'Depósito',
        'location' => 'Localização',
        'adjustment_type' => 'Tipo',
        'reason' => 'Motivo',
        'value' => 'Valor',
        'by' => 'Por',
        'customer' => 'Cliente',
        'total' => 'Total',
        'units' => 'Unidades',
        'status' => 'Status',
        'supplier' => 'Fornecedor',
        'expected' => 'Previsto',
        'requested_by' => 'Solicitado por',
        'decided_by' => 'Decidido por',
        'notes' => 'Observações',
        'amount' => 'Valor',
        'reference' => 'Referência',
        'order' => 'Pedido',
        'refund' => 'Reembolso',
        'carrier' => 'Transportadora',
        'tracking' => 'Rastreio',
        'imported' => 'Criados',
        'updated' => 'Atualizados',
        'skipped' => 'Ignorados',
        'errors' => 'Erros',
    ],

    'imports' => [
        'products' => 'produtos',
        'orders' => 'pedidos',
        'users' => 'usuários',
        'other' => 'dados',
    ],

    'no_customer' => 'Sem cliente',

    'approval_note' => 'Aprove ou rejeite esta solicitação no Inventoros.',

    'buttons' => [
        'open' => 'Abrir no Inventoros',
        'review' => 'Revisar no Inventoros',
        'log' => 'Abrir o registro de entregas',
    ],

    'digest' => [
        'title' => '{1} 1 atualização do Inventoros|[2,*] :count atualizações do Inventoros',
        'summary' => '{1} Resumo de 1 evento|[2,*] Resumo de :count eventos',
        'hourly' => 'Resumo por hora',
        'daily' => 'Resumo diário',
        'more' => 'E mais :count no registro de envios',
    ],

    'test' => [
        'title' => 'O Inventoros está conectado',
        'body' => 'As notificações de :organization aparecerão neste canal.',
    ],

    'errors' => [
        'channel_disabled' => 'O canal está desativado.',
    ],

    'flash' => [
        'channel_saved' => 'Canal salvo.',
        'channel_deleted' => 'Canal excluído.',
        'test_queued' => 'Mensagem de teste na fila. O resultado aparece no registro de envios.',
        'rule_saved' => 'Regra salva.',
        'rule_deleted' => 'Regra excluída.',
        'resend_queued' => 'Envio colocado na fila novamente.',
        'resent_many' => '{0} Nenhum envio com falha para reenviar.|{1} 1 envio com falha colocado na fila novamente.|[2,*] :count envios com falha colocados na fila novamente.',
        'not_dead' => 'Somente envios com falha podem ser reenviados.',
    ],

    'validation' => [
        'webhook_required' => 'Informe a URL do webhook do fluxo de trabalho.',
        'webhook_invalid' => 'Use a URL de um fluxo de trabalho do Teams que começa com o gatilho "When a Teams webhook request is received" (https://...environment.api.powerplatform.com/...).',
        'webhook_retired' => 'Os webhooks de conectores do Office 365 foram descontinuados. Crie um fluxo de trabalho do Teams e cole a URL dele.',
        'unknown_warehouse' => 'Escolha depósitos desta organização.',
        'unknown_category' => 'Escolha categorias desta organização.',
    ],
];
