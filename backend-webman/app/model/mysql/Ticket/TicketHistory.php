<?php

namespace app\model\mysql\Ticket;

use think\helper\Str;
use think\Model;

/**
 * 工单历史模型：只追加不修改，action_type 词与整数互转。
 */
class TicketHistory extends Model
{
    protected $table = 'ticket_history';

    /**
     * 覆盖父类魔术赋值，让 action_type 赋值立即走 setActionTypeAttr。
     */
    public function __set(string $name, $value): void
    {
        $method = 'set' . Str::studly($name) . 'Attr';
        if (method_exists($this, $method)) {
            $value = $this->$method($value);
            $this->setData($name, $value);
            return;
        }

        parent::__set($name, $value);
    }

    /**
     * 写一条历史记录，create_time 为当前 UTC。
     */
    public function addHistory(int $shopId, int $ticketId, int $actionType, int $operatorId, string $content = ''): void
    {
        $model = new self();
        $model->shop_id = $shopId;
        $model->ticket_id = $ticketId;
        $model->action_type = $actionType;
        $model->operator_id = $operatorId;
        $model->content = $content;
        $model->create_time = gmdate('Y-m-d H:i:s');
        $model->save();
    }

    /**
     * 动作类型：int → 可读词。
     */
    public function getActionTypeAttr($value): string
    {
        $map = config('system.ticket.action_type', []);

        return $map[$value] ?? '';
    }

    /**
     * 动作类型：词或 int → int。
     */
    public function setActionTypeAttr($value): int
    {
        $map = config('system.ticket.action_type', []);

        if (is_int($value) || (is_string($value) && ctype_digit($value))) {
            $code = (int)$value;
            if (isset($map[$code])) {
                return $code;
            }
            throwExceptionMsg('工单动作类型不合法', config('status.error'));
        }

        $words = array_flip($map);
        if (is_string($value) && isset($words[$value])) {
            return (int)$words[$value];
        }

        throwExceptionMsg('工单动作类型不合法', config('status.error'));
    }
}
