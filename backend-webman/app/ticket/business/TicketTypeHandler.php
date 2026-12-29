<?php

namespace app\ticket\business;

/**
 * 工单类型处理器：按类型校验必填字段并归一化本类型字段。
 * 只负责「这类工单要什么字段」，状态流转由 TicketStateMachine 管。
 */
interface TicketTypeHandler
{
    /**
     * 校验本类型必填字段，不合法抛业务异常。
     */
    public function validate(array $data): void;

    /**
     * 归一化本类型字段，非本类型字段置空。
     */
    public function normalize(array $data): array;
}
