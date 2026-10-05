<?php

return [
    'events' => [
        'stock' => [
            'low' => 'Низкий запас',
            'warehouse_low' => 'Низкий запас на складе',
            'variant_low' => 'Низкий запас (вариант)',
            'out' => 'Нет в наличии',
            'adjusted' => 'Запасы скорректированы',
        ],
        'order' => [
            'created' => 'Заказ создан',
            'approved' => 'Заказ одобрен',
            'shipped' => 'Заказ отправлен',
            'cancelled' => 'Заказ отменён',
        ],
        'purchase_order' => [
            'sent' => 'Заказ поставщику отправлен',
            'received' => 'Заказ поставщику получен',
        ],
        'approval' => [
            'requested' => 'Запрошено одобрение',
            'decided' => 'Решение по одобрению принято',
        ],
        'return' => [
            'requested' => 'Запрошен возврат',
        ],
        'shipment' => [
            'delivered' => 'Отправление доставлено',
        ],
        'import' => [
            'finished' => 'Импорт завершён',
        ],
    ],

    'titles' => [
        'low_stock' => 'Низкий запас: :name',
        'out_of_stock' => 'Нет в наличии: :name',
        'warehouse_low_stock' => 'Низкий запас на складе :warehouse: :name',
        'adjusted' => 'Запасы скорректированы: :name :quantity',
        'order_created' => 'Новый заказ :number',
        'order_approved' => 'Заказ :number одобрен',
        'order_shipped' => 'Заказ :number отправлен',
        'order_cancelled' => 'Заказ :number отменён',
        'po_sent' => 'Заказ поставщику :number отправлен',
        'po_received' => 'Заказ поставщику :number получен',
        'approval_requested' => 'Требуется одобрение: :what',
        'approval_approved' => 'Одобрено: :what',
        'approval_rejected' => 'Отклонено: :what',
        'return_requested' => 'Запрошен возврат :number',
        'shipment_delivered' => 'Заказ :number доставлен',
        'import_completed' => 'Импорт :what завершён',
        'import_failed' => 'Импорт :what не удался',
    ],

    'summaries' => [
        'on_hand' => 'В наличии: :quantity (минимум :minimum).',
        'warehouse_on_hand' => 'В наличии на складе :warehouse: :quantity.',
        'adjusted' => 'Остаток изменился с :before на :after.',
        'order' => ':customer, :total',
        'purchase_order' => ':supplier, :total',
        'return' => 'По заказу :order. Причина: :reason',
        'shipment' => ':carrier, трек-номер :tracking',
        'import_completed' => 'Создано: :imported, обновлено: :updated.',
        'import_failed' => 'Импорт остановлен из-за ошибки. Откройте «Импорт/экспорт», чтобы узнать подробности.',
    ],

    'fields' => [
        'sku' => 'Артикул',
        'on_hand' => 'В наличии',
        'minimum' => 'Минимум',
        'category' => 'Категория',
        'warehouse' => 'Склад',
        'location' => 'Место хранения',
        'adjustment_type' => 'Тип',
        'reason' => 'Причина',
        'value' => 'Стоимость',
        'by' => 'Кем',
        'customer' => 'Клиент',
        'total' => 'Итого',
        'units' => 'Единицы',
        'status' => 'Статус',
        'supplier' => 'Поставщик',
        'expected' => 'Ожидается',
        'requested_by' => 'Запросил',
        'decided_by' => 'Решение принял',
        'notes' => 'Примечания',
        'amount' => 'Сумма',
        'reference' => 'Ссылка',
        'order' => 'Заказ',
        'refund' => 'Возврат средств',
        'carrier' => 'Перевозчик',
        'tracking' => 'Отслеживание',
        'imported' => 'Создано',
        'updated' => 'Обновлено',
        'skipped' => 'Пропущено',
        'errors' => 'Ошибки',
    ],

    'imports' => [
        'products' => 'товаров',
        'orders' => 'заказов',
        'users' => 'пользователей',
        'other' => 'данных',
    ],

    'no_customer' => 'Без клиента',

    'approval_note' => 'Одобрите или отклоните этот запрос в Inventoros.',

    'buttons' => [
        'open' => 'Открыть в Inventoros',
        'review' => 'Проверить в Inventoros',
        'log' => 'Открыть журнал отправки',
    ],

    'digest' => [
        'title' => '{1} 1 обновление Inventoros|[2,*] Обновлений Inventoros: :count',
        'summary' => '{1} Сводка: 1 событие|[2,*] Сводка, событий: :count',
        'hourly' => 'Ежечасная сводка',
        'daily' => 'Ежедневная сводка',
        'more' => 'И ещё :count в журнале доставки',
    ],

    'test' => [
        'title' => 'Inventoros подключён',
        'body' => 'Уведомления от :organization будут появляться в этом канале.',
    ],

    'errors' => [
        'channel_disabled' => 'Канал выключен.',
    ],

    'flash' => [
        'channel_saved' => 'Канал сохранён.',
        'channel_deleted' => 'Канал удалён.',
        'test_queued' => 'Тестовое сообщение поставлено в очередь. Результат появится в журнале доставки.',
        'rule_saved' => 'Правило сохранено.',
        'rule_deleted' => 'Правило удалено.',
        'resend_queued' => 'Доставка снова поставлена в очередь.',
        'resent_many' => '{0} Нет неудачных доставок для повторной отправки.|{1} 1 неудачная доставка снова поставлена в очередь.|[2,*] Неудачных доставок снова поставлено в очередь: :count.',
        'not_dead' => 'Повторно отправить можно только неудачные доставки.',
    ],

    'validation' => [
        'webhook_required' => 'Введите URL веб-перехватчика рабочего процесса.',
        'webhook_invalid' => 'Используйте URL рабочего процесса Teams, который начинается с триггера "When a Teams webhook request is received" (https://...environment.api.powerplatform.com/...).',
        'webhook_retired' => 'Веб-перехватчики соединителей Office 365 больше не поддерживаются. Создайте рабочий процесс Teams и вставьте его URL.',
        'unknown_warehouse' => 'Выберите склады из этой организации.',
        'unknown_category' => 'Выберите категории из этой организации.',
    ],
];
