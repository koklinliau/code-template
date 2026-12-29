<?php

namespace app\ticket\business;

/**
 * 工单状态机：定义允许的状态流转，非法流转统一抛 state_conflict。
 */
class TicketStateMachine
{
    public const PENDING = 1;
    public const PROCESSING = 2;
    public const FINISHED = 3;
    public const CANCELLED = 4;

    private const TRANSITIONS = [
        self::PENDING    => [self::PROCESSING, self::CANCELLED],
        self::PROCESSING => [self::FINISHED, self::CANCELLED],
        self::FINISHED   => [],
        self::CANCELLED  => [],
    ];

    /**
     * 断言可以从 $from 流转到 $to，不允许时抛 state_conflict。
     */
    public static function assertCanTransfer(int $from, int $to): void
    {
        if (!self::canTransfer($from, $to)) {
            throwExceptionMsg('当前工单状态不允许此操作', config('status.state_conflict'));
        }
    }

    /**
     * 判断 $from → $to 是否为允许的流转。
     */
    public static function canTransfer(int $from, int $to): bool
    {
        return in_array($to, self::TRANSITIONS[$from] ?? [], true);
    }
}
