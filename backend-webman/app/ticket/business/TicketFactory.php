<?php

namespace app\ticket\business;

/**
 * 工单工厂：按类型创建对应的字段处理器。
 */
class TicketFactory
{
    public static function create(int $type): TicketTypeHandler
    {
        if ($type === 1) {
            return new RepairTicket();
        }

        if ($type === 2) {
            return new ComplaintTicket();
        }

        throwExceptionMsg('工单类型不合法', config('status.error'));
    }
}
