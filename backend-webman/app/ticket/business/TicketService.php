<?php

namespace app\ticket\business;

use app\common\business\BaseBusiness;
use app\common\lib\Page;
use app\model\mysql\Ticket\Ticket;
use app\model\mysql\Ticket\TicketHistory;
use think\facade\Db;

/**
 * 工单业务：提交、接单、完成、取消、列表、详情。
 * 所有状态变更走「事务 + 状态机预判 + 条件更新防并发」。
 */
class TicketService extends BaseBusiness
{
    private const ACTION_SUBMIT = 1;
    private const ACTION_ACCEPT = 2;
    private const ACTION_FINISH = 3;
    private const ACTION_CANCEL = 4;

    private int $shopId;
    private int $operatorId;

    public function __construct(int $shopId, int $operatorId = 0)
    {
        $this->shopId = $shopId;
        $this->operatorId = $operatorId;
    }

    /**
     * 提交工单：默认待接单状态，同时写一条 submit 历史。
     */
    public function submit(array $data): int
    {
        $rawType = $data['type'] ?? 0;
        $type = is_int($rawType) || (is_string($rawType) && is_numeric($rawType)) ? (int)$rawType : 0;

        // 按类型校验必填字段并归一化本类型字段；状态流转仍由 TicketStateMachine 管
        $handler = TicketFactory::create($type);
        $handler->validate($data);
        $normalized = $handler->normalize($data);

        $now = gmdate('Y-m-d H:i:s');

        $payload = [
            'shop_id'     => $this->shopId,
            'type'        => $type,
            'status'      => TicketStateMachine::PENDING,
            'title'       => $this->stringValue($data['title'] ?? null),
            'content'     => $this->stringValue($data['content'] ?? null),
            'device_no'   => $this->stringValue($normalized['device_no'] ?? ''),
            'order_no'    => $this->stringValue($normalized['order_no'] ?? ''),
            'extra'       => $data['extra'] ?? null,
            'create_time' => $now,
            'update_time' => $now,
            'remove_time' => null,
        ];

        return Db::transaction(function () use ($payload) {
            $model = new Ticket();
            $model->save($payload);
            $id = (int)$model->getData('id');

            (new TicketHistory())->addHistory(
                $this->shopId,
                $id,
                self::ACTION_SUBMIT,
                $this->operatorId,
                ''
            );

            return $id;
        });
    }

    /**
     * 接单：待接单 → 处理中。
     */
    public function accept(int $id): void
    {
        $this->transfer($id, TicketStateMachine::PROCESSING, self::ACTION_ACCEPT, '');
    }

    /**
     * 完成：处理中 → 已完成。
     */
    public function complete(int $id): void
    {
        $this->transfer($id, TicketStateMachine::FINISHED, self::ACTION_FINISH, '');
    }

    /**
     * 取消：待接单/处理中 → 已取消，历史记录原因。
     */
    public function cancel(int $id, string $reason = ''): void
    {
        $this->transfer($id, TicketStateMachine::CANCELLED, self::ACTION_CANCEL, $reason);
    }

    /**
     * 列表：按 shop_id 隔离、排除已软删，可按 status、type 筛选。
     */
    public function list(array $data): array
    {
        $page = isset($data['page']) && $data['page'] !== '' ? (int)$data['page'] : 1;
        $defaultPageSize = (int)config('ticket.manipulate.list.page_size', 20);
        $pageSize = isset($data['page_size']) && $data['page_size'] !== '' ? (int)$data['page_size'] : $defaultPageSize;
        $pageData = Page::pageData($page, $pageSize);

        $query = (new Ticket())
            ->where('shop_id', $this->shopId)
            ->whereNull('remove_time');

        if (isset($data['status']) && $data['status'] !== '' && $data['status'] !== null) {
            $query->where('status', (int)$data['status']);
        }

        if (isset($data['type']) && $data['type'] !== '' && $data['type'] !== null) {
            $query->where('type', (int)$data['type']);
        }

        $total = (int)(clone $query)->count();

        $rows = $query
            ->order('id', 'desc')
            ->limit($pageData['offset'], $pageData['page_size'])
            ->select();

        $list = [];
        foreach ($rows as $row) {
            $list[] = $this->formatRow($row);
        }

        return ['list' => $list, 'total' => $total];
    }

    /**
     * 详情：含历史数组，每条 action_type 为 config 里的可读词。
     */
    public function detail(int $id): array
    {
        $row = (new Ticket())
            ->where('id', $id)
            ->where('shop_id', $this->shopId)
            ->whereNull('remove_time')
            ->find();

        if (!$row) {
            throwExceptionMsg('工单不存在', config('status.error'));
        }

        $item = $this->formatRow($row);

        $histories = (new TicketHistory())
            ->where('ticket_id', $id)
            ->where('shop_id', $this->shopId)
            ->order('id', 'asc')
            ->select();

        $history = [];
        foreach ($histories as $h) {
            $ha = $h->toArray();
            $ha['action_type'] = $h->action_type;
            $history[] = $ha;
        }

        $item['history'] = $history;

        return $item;
    }

    /**
     * 统一状态流转套路：事务内查工单 → 状态机预判 → 条件更新防并发 → 写历史。
     */
    private function transfer(int $id, int $target, int $actionType, string $content): void
    {
        Db::transaction(function () use ($id, $target, $actionType, $content) {
            $ticket = Db::table('ticket')
                ->where('id', $id)
                ->where('shop_id', $this->shopId)
                ->whereNull('remove_time')
                ->find();

            if (!$ticket) {
                throwExceptionMsg('工单不存在', config('status.error'));
            }

            $current = (int)$ticket['status'];
            TicketStateMachine::assertCanTransfer($current, $target);

            $now = gmdate('Y-m-d H:i:s');
            $affected = Db::table('ticket')
                ->where('id', $id)
                ->where('shop_id', $this->shopId)
                ->where('status', $current)
                ->whereNull('remove_time')
                ->update([
                    'status'      => $target,
                    'update_time' => $now,
                ]);

            if ($affected === 0) {
                throwExceptionMsg('当前工单状态不允许此操作', config('status.state_conflict'));
            }

            (new TicketHistory())->addHistory(
                $this->shopId,
                $id,
                $actionType,
                $this->operatorId,
                $content
            );
        });
    }

    /**
     * 统一输出形状：status/type 可读词、extra 数组。
     */
    private function formatRow(Ticket $row): array
    {
        $item = $row->toArray();
        $item['status'] = $row->status;
        $item['type'] = $row->type;
        $item['extra'] = $row->extra;

        return $item;
    }

    /**
     * 标量字符串字段兜底：非字符串标量转字符串，数组/对象等一律置空，避免数组强转报错。
     */
    private function stringValue($value): string
    {
        if (is_string($value)) {
            return $value;
        }

        if (is_int($value) || is_float($value)) {
            return (string)$value;
        }

        return '';
    }
}
