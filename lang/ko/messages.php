<?php

return [
    'events' => [
        'stock' => [
            'low' => '재고 부족',
            'warehouse_low' => '창고 재고 부족',
            'variant_low' => '재고 부족(옵션)',
            'out' => '품절',
            'adjusted' => '재고 조정됨',
        ],
        'order' => [
            'created' => '주문 생성됨',
            'approved' => '주문 승인됨',
            'shipped' => '주문 발송됨',
            'cancelled' => '주문 취소됨',
        ],
        'purchase_order' => [
            'sent' => '구매 주문서 발송됨',
            'received' => '구매 주문서 입고됨',
        ],
        'approval' => [
            'requested' => '승인 요청됨',
            'decided' => '승인 결정됨',
        ],
        'return' => [
            'requested' => '반품 요청됨',
        ],
        'shipment' => [
            'delivered' => '배송 완료',
        ],
        'import' => [
            'finished' => '가져오기 완료',
        ],
    ],

    'titles' => [
        'low_stock' => '재고 부족: :name',
        'out_of_stock' => '품절: :name',
        'warehouse_low_stock' => ':warehouse 재고 부족: :name',
        'adjusted' => '재고 조정됨: :name :quantity',
        'order_created' => '새 주문 :number',
        'order_approved' => '주문 :number 승인됨',
        'order_shipped' => '주문 :number 발송됨',
        'order_cancelled' => '주문 :number 취소됨',
        'po_sent' => '구매 주문서 :number 발송됨',
        'po_received' => '구매 주문서 :number 입고됨',
        'approval_requested' => '승인 필요: :what',
        'approval_approved' => '승인됨: :what',
        'approval_rejected' => '거부됨: :what',
        'return_requested' => '반품 :number 요청됨',
        'shipment_delivered' => '주문 :number 배송 완료',
        'import_completed' => ':what 가져오기 완료',
        'import_failed' => ':what 가져오기 실패',
    ],

    'summaries' => [
        'on_hand' => '보유 수량 :quantity(최소 :minimum).',
        'warehouse_on_hand' => ':warehouse 보유 수량 :quantity.',
        'adjusted' => '보유 수량이 :before에서 :after(으)로 변경되었습니다.',
        'order' => ':customer, :total',
        'purchase_order' => ':supplier, :total',
        'return' => '주문 :order. 사유: :reason',
        'shipment' => ':carrier, 운송장 :tracking',
        'import_completed' => ':imported개 생성, :updated개 업데이트됨.',
        'import_failed' => '오류로 인해 가져오기가 중단되었습니다. 가져오기/내보내기에서 자세한 내용을 확인하세요.',
    ],

    'fields' => [
        'sku' => 'SKU',
        'on_hand' => '보유 수량',
        'minimum' => '최소',
        'category' => '카테고리',
        'warehouse' => '창고',
        'location' => '위치',
        'adjustment_type' => '유형',
        'reason' => '사유',
        'value' => '금액',
        'by' => '처리자',
        'customer' => '고객',
        'total' => '합계',
        'units' => '수량',
        'status' => '상태',
        'supplier' => '공급업체',
        'expected' => '입고 예정',
        'requested_by' => '요청자',
        'decided_by' => '결정자',
        'notes' => '메모',
        'amount' => '금액',
        'reference' => '참조',
        'order' => '주문',
        'refund' => '환불',
        'carrier' => '배송업체',
        'tracking' => '운송장',
        'imported' => '생성됨',
        'updated' => '업데이트됨',
        'skipped' => '건너뜀',
        'errors' => '오류',
    ],

    'imports' => [
        'products' => '제품',
        'orders' => '주문',
        'users' => '사용자',
        'other' => '데이터',
    ],

    'no_customer' => '고객 없음',

    'approval_note' => '이 요청은 Inventoros에서 승인하거나 거부하세요.',

    'buttons' => [
        'open' => 'Inventoros에서 열기',
        'review' => 'Inventoros에서 검토',
        'log' => '전송 기록 열기',
    ],

    'digest' => [
        'title' => '{1} Inventoros 업데이트 1개|[2,*] Inventoros 업데이트 :count개',
        'summary' => '{1} 이벤트 1개 요약|[2,*] 이벤트 :count개 요약',
        'hourly' => '매시간 요약',
        'daily' => '일일 요약',
        'more' => '외 :count개는 전송 기록에 있습니다',
    ],

    'test' => [
        'title' => 'Inventoros가 연결되었습니다',
        'body' => ':organization의 알림이 이 채널에 표시됩니다.',
    ],

    'errors' => [
        'channel_disabled' => '채널이 꺼져 있습니다.',
    ],

    'flash' => [
        'channel_saved' => '채널을 저장했습니다.',
        'channel_deleted' => '채널을 삭제했습니다.',
        'test_queued' => '테스트 메시지가 대기열에 추가되었습니다. 결과는 전송 기록에 표시됩니다.',
        'rule_saved' => '규칙을 저장했습니다.',
        'rule_deleted' => '규칙을 삭제했습니다.',
        'resend_queued' => '전송이 다시 대기열에 추가되었습니다.',
        'resent_many' => '{0} 다시 보낼 실패한 전송이 없습니다.|{1} 실패한 전송 1개가 다시 대기열에 추가되었습니다.|[2,*] 실패한 전송 :count개가 다시 대기열에 추가되었습니다.',
        'not_dead' => '실패한 전송만 다시 보낼 수 있습니다.',
    ],

    'validation' => [
        'webhook_required' => '워크플로 웹후크 URL을 입력하세요.',
        'webhook_invalid' => '"When a Teams webhook request is received" 트리거로 시작하는 Teams 워크플로의 URL(https://...environment.api.powerplatform.com/...)을 사용하세요.',
        'webhook_retired' => 'Office 365 커넥터 웹후크는 종료되었습니다. 대신 Teams 워크플로를 만들고 해당 URL을 붙여 넣으세요.',
        'unknown_warehouse' => '이 조직의 창고를 선택하세요.',
        'unknown_category' => '이 조직의 카테고리를 선택하세요.',
    ],
];
