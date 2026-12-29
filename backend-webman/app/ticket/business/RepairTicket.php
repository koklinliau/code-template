<?php

namespace app\ticket\business;

/**
 * 维修工单：必须填写设备编号，订单号置空。
 */
class RepairTicket implements TicketTypeHandler
{
    public function validate(array $data): void
    {
        $deviceNo = $data['device_no'] ?? '';
        if (!is_string($deviceNo) || trim($deviceNo) === '') {
            throwExceptionMsg('维修工单必须填写设备编号');
        }
    }

    public function normalize(array $data): array
    {
        $deviceNo = $data['device_no'] ?? '';

        return [
            'device_no' => is_string($deviceNo) ? trim($deviceNo) : '',
            'order_no'  => '',
        ];
    }
}
