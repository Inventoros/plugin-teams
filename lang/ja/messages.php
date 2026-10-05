<?php

return [
    'events' => [
        'stock' => [
            'low' => '在庫僅少',
            'warehouse_low' => '倉庫の在庫僅少',
            'variant_low' => '在庫僅少 (バリエーション)',
            'out' => '在庫切れ',
            'adjusted' => '在庫調整',
        ],
        'order' => [
            'created' => '注文作成',
            'approved' => '注文承認',
            'shipped' => '注文発送',
            'cancelled' => '注文キャンセル',
        ],
        'purchase_order' => [
            'sent' => '発注書送信',
            'received' => '発注書入荷',
        ],
        'approval' => [
            'requested' => '承認リクエスト',
            'decided' => '承認の決定',
        ],
        'return' => [
            'requested' => '返品リクエスト',
        ],
        'shipment' => [
            'delivered' => '配送完了',
        ],
        'import' => [
            'finished' => 'インポート完了',
        ],
    ],

    'titles' => [
        'low_stock' => '在庫僅少: :name',
        'out_of_stock' => '在庫切れ: :name',
        'warehouse_low_stock' => ':warehouse で在庫僅少: :name',
        'adjusted' => '在庫調整: :name :quantity',
        'order_created' => '新規注文 :number',
        'order_approved' => '注文 :number が承認されました',
        'order_shipped' => '注文 :number が発送されました',
        'order_cancelled' => '注文 :number がキャンセルされました',
        'po_sent' => '発注書 :number を送信しました',
        'po_received' => '発注書 :number が入荷しました',
        'approval_requested' => '承認が必要: :what',
        'approval_approved' => '承認済み: :what',
        'approval_rejected' => '却下: :what',
        'return_requested' => '返品 :number がリクエストされました',
        'shipment_delivered' => '注文 :number が配達されました',
        'import_completed' => ':what のインポートが完了しました',
        'import_failed' => ':what のインポートに失敗しました',
    ],

    'summaries' => [
        'on_hand' => '在庫 :quantity (最小 :minimum)。',
        'warehouse_on_hand' => ':warehouse の在庫 :quantity。',
        'adjusted' => '在庫数が :before から :after に変わりました。',
        'order' => ':customer、:total',
        'purchase_order' => ':supplier、:total',
        'return' => '注文 :order。理由: :reason',
        'shipment' => ':carrier、追跡番号 :tracking',
        'import_completed' => ':imported 件作成、:updated 件更新しました。',
        'import_failed' => 'エラーによりインポートが停止しました。インポート/エクスポートを開いて詳細を確認してください。',
    ],

    'fields' => [
        'sku' => 'SKU',
        'on_hand' => '在庫数',
        'minimum' => '最小',
        'category' => 'カテゴリ',
        'warehouse' => '倉庫',
        'location' => 'ロケーション',
        'adjustment_type' => '種類',
        'reason' => '理由',
        'value' => '金額',
        'by' => '実行者',
        'customer' => '顧客',
        'total' => '合計',
        'units' => '数量',
        'status' => 'ステータス',
        'supplier' => '仕入先',
        'expected' => '入荷予定',
        'requested_by' => 'リクエスト者',
        'decided_by' => '決定者',
        'notes' => 'メモ',
        'amount' => '金額',
        'reference' => '参照',
        'order' => '注文',
        'refund' => '返金',
        'carrier' => '配送業者',
        'tracking' => '追跡',
        'imported' => '作成',
        'updated' => '更新',
        'skipped' => 'スキップ',
        'errors' => 'エラー',
    ],

    'imports' => [
        'products' => '商品',
        'orders' => '注文',
        'users' => 'ユーザー',
        'other' => 'データ',
    ],

    'no_customer' => '顧客なし',

    'approval_note' => 'このリクエストは Inventoros で承認または却下してください。',

    'buttons' => [
        'open' => 'Inventoros で開く',
        'review' => 'Inventoros で確認',
        'log' => '配信ログを開く',
    ],

    'digest' => [
        'title' => '{1} Inventoros の更新 1 件|[2,*] Inventoros の更新 :count 件',
        'summary' => '{1} 1 件のイベントのダイジェスト|[2,*] :count 件のイベントのダイジェスト',
        'hourly' => '1 時間ごとのダイジェスト',
        'daily' => '日次ダイジェスト',
        'more' => 'ほか :count 件は配信ログにあります',
    ],

    'test' => [
        'title' => 'Inventoros が接続されました',
        'body' => ':organization からの通知がこのチャンネルに表示されます。',
    ],

    'errors' => [
        'channel_disabled' => 'チャンネルはオフになっています。',
    ],

    'flash' => [
        'channel_saved' => 'チャンネルを保存しました。',
        'channel_deleted' => 'チャンネルを削除しました。',
        'test_queued' => 'テストメッセージをキューに追加しました。結果は配信ログに表示されます。',
        'rule_saved' => 'ルールを保存しました。',
        'rule_deleted' => 'ルールを削除しました。',
        'resend_queued' => '配信を再度キューに追加しました。',
        'resent_many' => '{0} 再送信する失敗した配信はありません。|{1} 失敗した配信 1 件を再度キューに追加しました。|[2,*] 失敗した配信 :count 件を再度キューに追加しました。',
        'not_dead' => '再送信できるのは失敗した配信のみです。',
    ],

    'validation' => [
        'webhook_required' => 'ワークフローの Webhook URL を入力してください。',
        'webhook_invalid' => '「When a Teams webhook request is received」トリガーで始まる Teams ワークフローの URL (https://...environment.api.powerplatform.com/...) を使用してください。',
        'webhook_retired' => 'Office 365 コネクタの Webhook は廃止されました。代わりに Teams ワークフローを作成し、その URL を貼り付けてください。',
        'unknown_warehouse' => 'この組織の倉庫を選択してください。',
        'unknown_category' => 'この組織のカテゴリを選択してください。',
    ],
];
