<?php

return [
    'events' => [
        'stock' => [
            'low' => '库存不足',
            'warehouse_low' => '仓库库存不足',
            'variant_low' => '库存不足（变体）',
            'out' => '缺货',
            'adjusted' => '库存已调整',
        ],
        'order' => [
            'created' => '订单已创建',
            'approved' => '订单已批准',
            'shipped' => '订单已发货',
            'cancelled' => '订单已取消',
        ],
        'purchase_order' => [
            'sent' => '采购单已发送',
            'received' => '采购单已收货',
        ],
        'approval' => [
            'requested' => '已请求审批',
            'decided' => '审批已决定',
        ],
        'return' => [
            'requested' => '已申请退货',
        ],
        'shipment' => [
            'delivered' => '货件已送达',
        ],
        'import' => [
            'finished' => '导入已完成',
        ],
    ],

    'titles' => [
        'low_stock' => '库存不足：:name',
        'out_of_stock' => '缺货：:name',
        'warehouse_low_stock' => ':warehouse 库存不足：:name',
        'adjusted' => '库存已调整：:name :quantity',
        'order_created' => '新订单 :number',
        'order_approved' => '订单 :number 已批准',
        'order_shipped' => '订单 :number 已发货',
        'order_cancelled' => '订单 :number 已取消',
        'po_sent' => '采购单 :number 已发送',
        'po_received' => '采购单 :number 已收货',
        'approval_requested' => '需要审批：:what',
        'approval_approved' => '已批准：:what',
        'approval_rejected' => '已拒绝：:what',
        'return_requested' => '已申请退货 :number',
        'shipment_delivered' => '订单 :number 已送达',
        'import_completed' => ':what导入已完成',
        'import_failed' => ':what导入失败',
    ],

    'summaries' => [
        'on_hand' => '现有库存 :quantity（最低 :minimum）。',
        'warehouse_on_hand' => ':warehouse 现有库存 :quantity。',
        'adjusted' => '现有库存从 :before 变为 :after。',
        'order' => ':customer，:total',
        'purchase_order' => ':supplier，:total',
        'return' => '订单 :order。原因：:reason',
        'shipment' => ':carrier，运单号 :tracking',
        'import_completed' => '已创建 :imported 条，已更新 :updated 条。',
        'import_failed' => '导入因错误而停止。请打开“导入/导出”查看详情。',
    ],

    'fields' => [
        'sku' => 'SKU',
        'on_hand' => '现有库存',
        'minimum' => '最低',
        'category' => '分类',
        'warehouse' => '仓库',
        'location' => '库位',
        'adjustment_type' => '类型',
        'reason' => '原因',
        'value' => '金额',
        'by' => '操作人',
        'customer' => '客户',
        'total' => '总计',
        'units' => '数量',
        'status' => '状态',
        'supplier' => '供应商',
        'expected' => '预计到货',
        'requested_by' => '申请人',
        'decided_by' => '决定人',
        'notes' => '备注',
        'amount' => '金额',
        'reference' => '参考号',
        'order' => '订单',
        'refund' => '退款',
        'carrier' => '承运商',
        'tracking' => '物流跟踪',
        'imported' => '已创建',
        'updated' => '已更新',
        'skipped' => '已跳过',
        'errors' => '错误',
    ],

    'imports' => [
        'products' => '产品',
        'orders' => '订单',
        'users' => '用户',
        'other' => '数据',
    ],

    'no_customer' => '无客户',

    'approval_note' => '请在 Inventoros 中批准或拒绝此请求。',

    'buttons' => [
        'open' => '在 Inventoros 中打开',
        'review' => '在 Inventoros 中审核',
        'log' => '打开发送日志',
    ],

    'digest' => [
        'title' => '{1} 1 条 Inventoros 更新|[2,*] :count 条 Inventoros 更新',
        'summary' => '{1} 1 个事件的摘要|[2,*] :count 个事件的摘要',
        'hourly' => '每小时摘要',
        'daily' => '每日摘要',
        'more' => '另有 :count 条，请查看发送日志',
    ],

    'test' => [
        'title' => 'Inventoros 已连接',
        'body' => '来自 :organization 的通知将显示在此频道中。',
    ],

    'errors' => [
        'channel_disabled' => '该频道已关闭。',
    ],

    'flash' => [
        'channel_saved' => '频道已保存。',
        'channel_deleted' => '频道已删除。',
        'test_queued' => '测试消息已加入队列。结果将显示在发送日志中。',
        'rule_saved' => '规则已保存。',
        'rule_deleted' => '规则已删除。',
        'resend_queued' => '已重新加入发送队列。',
        'resent_many' => '{0} 没有需要重新发送的失败消息。|{1} 已将 1 条失败消息重新加入队列。|[2,*] 已将 :count 条失败消息重新加入队列。',
        'not_dead' => '只能重新发送失败的消息。',
    ],

    'validation' => [
        'webhook_required' => '请输入工作流 Webhook URL。',
        'webhook_invalid' => '请使用以 "When a Teams webhook request is received" 触发器开始的 Teams 工作流的 URL (https://...environment.api.powerplatform.com/...)。',
        'webhook_retired' => 'Office 365 连接器 Webhook 已停用。请改为创建 Teams 工作流并粘贴其 URL。',
        'unknown_warehouse' => '请选择此组织中的仓库。',
        'unknown_category' => '请选择此组织中的分类。',
    ],
];
