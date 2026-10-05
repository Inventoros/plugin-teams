<?php

return [
    'events' => [
        'stock' => [
            'low' => 'Düşük stok',
            'warehouse_low' => 'Bir depoda düşük stok',
            'variant_low' => 'Düşük stok (varyant)',
            'out' => 'Stokta yok',
            'adjusted' => 'Stok düzeltildi',
        ],
        'order' => [
            'created' => 'Sipariş oluşturuldu',
            'approved' => 'Sipariş onaylandı',
            'shipped' => 'Sipariş gönderildi',
            'cancelled' => 'Sipariş iptal edildi',
        ],
        'purchase_order' => [
            'sent' => 'Satın alma siparişi gönderildi',
            'received' => 'Satın alma siparişi teslim alındı',
        ],
        'approval' => [
            'requested' => 'Onay istendi',
            'decided' => 'Onay sonuçlandı',
        ],
        'return' => [
            'requested' => 'İade istendi',
        ],
        'shipment' => [
            'delivered' => 'Gönderi teslim edildi',
        ],
        'import' => [
            'finished' => 'İçe aktarma tamamlandı',
        ],
    ],

    'titles' => [
        'low_stock' => 'Düşük stok: :name',
        'out_of_stock' => 'Stokta yok: :name',
        'warehouse_low_stock' => ':warehouse deposunda düşük stok: :name',
        'adjusted' => 'Stok düzeltildi: :name :quantity',
        'order_created' => 'Yeni sipariş :number',
        'order_approved' => ':number numaralı sipariş onaylandı',
        'order_shipped' => ':number numaralı sipariş gönderildi',
        'order_cancelled' => ':number numaralı sipariş iptal edildi',
        'po_sent' => ':number numaralı satın alma siparişi gönderildi',
        'po_received' => ':number numaralı satın alma siparişi teslim alındı',
        'approval_requested' => 'Onay gerekiyor: :what',
        'approval_approved' => 'Onaylandı: :what',
        'approval_rejected' => 'Reddedildi: :what',
        'return_requested' => ':number numaralı iade istendi',
        'shipment_delivered' => ':number numaralı sipariş teslim edildi',
        'import_completed' => ':what içe aktarma işlemi tamamlandı',
        'import_failed' => ':what içe aktarma işlemi başarısız oldu',
    ],

    'summaries' => [
        'on_hand' => 'Eldeki miktar: :quantity (minimum :minimum).',
        'warehouse_on_hand' => ':warehouse deposunda eldeki miktar: :quantity.',
        'adjusted' => 'Eldeki miktar :before değerinden :after değerine değişti.',
        'order' => ':customer, :total',
        'purchase_order' => ':supplier, :total',
        'return' => 'Sipariş :order için. Neden: :reason',
        'shipment' => ':carrier, takip no :tracking',
        'import_completed' => ':imported oluşturuldu, :updated güncellendi.',
        'import_failed' => 'İçe aktarma bir hatayla durdu. Ne olduğunu görmek için İçe/Dışa Aktar sayfasını açın.',
    ],

    'fields' => [
        'sku' => 'SKU',
        'on_hand' => 'Eldeki miktar',
        'minimum' => 'Minimum',
        'category' => 'Kategori',
        'warehouse' => 'Depo',
        'location' => 'Konum',
        'adjustment_type' => 'Tür',
        'reason' => 'Neden',
        'value' => 'Değer',
        'by' => 'Yapan',
        'customer' => 'Müşteri',
        'total' => 'Toplam',
        'units' => 'Birim',
        'status' => 'Durum',
        'supplier' => 'Tedarikçi',
        'expected' => 'Beklenen',
        'requested_by' => 'İsteyen',
        'decided_by' => 'Karar veren',
        'notes' => 'Notlar',
        'amount' => 'Tutar',
        'reference' => 'Referans',
        'order' => 'Sipariş',
        'refund' => 'Geri ödeme',
        'carrier' => 'Kargo firması',
        'tracking' => 'Takip',
        'imported' => 'Oluşturulan',
        'updated' => 'Güncellenen',
        'skipped' => 'Atlanan',
        'errors' => 'Hatalar',
    ],

    'imports' => [
        'products' => 'Ürün',
        'orders' => 'Sipariş',
        'users' => 'Kullanıcı',
        'other' => 'Veri',
    ],

    'no_customer' => 'Müşteri yok',

    'approval_note' => 'Bu isteği Inventoros\'ta onaylayın veya reddedin.',

    'buttons' => [
        'open' => 'Inventoros\'ta aç',
        'review' => 'Inventoros\'ta incele',
        'log' => 'Teslim günlüğünü aç',
    ],

    'digest' => [
        'title' => '{1} 1 Inventoros güncellemesi|[2,*] :count Inventoros güncellemesi',
        'summary' => '{1} 1 olayın özeti|[2,*] :count olayın özeti',
        'hourly' => 'Saatlik özet',
        'daily' => 'Günlük özet',
        'more' => 'Gönderim günlüğünde :count tane daha',
    ],

    'test' => [
        'title' => 'Inventoros bağlandı',
        'body' => ':organization bildirimleri bu kanalda görünecek.',
    ],

    'errors' => [
        'channel_disabled' => 'Kanal kapalı.',
    ],

    'flash' => [
        'channel_saved' => 'Kanal kaydedildi.',
        'channel_deleted' => 'Kanal silindi.',
        'test_queued' => 'Test mesajı sıraya alındı. Sonucu gönderim günlüğünde görünür.',
        'rule_saved' => 'Kural kaydedildi.',
        'rule_deleted' => 'Kural silindi.',
        'resend_queued' => 'Gönderim yeniden sıraya alındı.',
        'resent_many' => '{0} Yeniden gönderilecek başarısız gönderim yok.|{1} 1 başarısız gönderim yeniden sıraya alındı.|[2,*] :count başarısız gönderim yeniden sıraya alındı.',
        'not_dead' => 'Yalnızca başarısız gönderimler yeniden gönderilebilir.',
    ],

    'validation' => [
        'webhook_required' => 'İş akışı webhook URL\'sini girin.',
        'webhook_invalid' => '"When a Teams webhook request is received" tetikleyicisiyle başlayan bir Teams iş akışının URL\'sini kullanın (https://...environment.api.powerplatform.com/...).',
        'webhook_retired' => 'Office 365 bağlayıcı webhook\'ları kullanımdan kaldırıldı. Bunun yerine bir Teams iş akışı oluşturup URL\'sini yapıştırın.',
        'unknown_warehouse' => 'Bu kuruluşa ait depoları seçin.',
        'unknown_category' => 'Bu kuruluşa ait kategorileri seçin.',
    ],
];
