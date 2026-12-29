<?php

namespace app\ticket\business;

/**
 * 投诉工单：必须填写订单号，设备编号置空。
 */
class ComplaintTicket implements TicketTypeHandler
{
    public function validate(array $data): void
    {
        $orderNo = $data['order_no'] ?? '';
        if (!is_string($orderNo) || trim($orderNo) === '') {
            throwExceptionMsg('投诉工单必须填写订单号');
        }
    }

    public function normalize(array $data): array
    {
        $orderNo = $data['order_no'] ?? '';

        return [
            'order_no'  => is_string($orderNo) ? trim($orderNo) : '',
            'device_no' => '',
        ];
    }
}
