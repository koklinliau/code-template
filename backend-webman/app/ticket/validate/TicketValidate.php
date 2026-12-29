<?php

namespace app\ticket\validate;

use app\common\validate\BaseValidate;

class TicketValidate extends BaseValidate
{
    protected $rule = [
        'id'        => 'require|integer|gt:0',
        'page'      => 'integer|egt:1',
        'page_size' => 'integer|between:1,100',
        'status'    => 'integer|in:1,2,3,4',
        'type'      => 'in:1,2',
        'title'     => 'require|string|max:100',
        'content'   => 'require|string',
        'device_no' => 'string|max:64',
        'order_no'  => 'string|max:64',
        'extra'     => 'extraData',
        'reason'    => 'string|max:255',
    ];

    protected $scene = [
        'list'     => ['page', 'page_size', 'status', 'type'],
        'detail'   => ['id'],
        'accept'   => ['id'],
        'complete' => ['id'],
        'cancel'   => ['id', 'reason'],
    ];

    /**
     * 提交场景：type 必填（列表筛选时 type 可省略）。
     */
    public function sceneSubmit(): void
    {
        $this->only(['type', 'title', 'content', 'device_no', 'order_no', 'extra'])
            ->append('type', 'require');
    }

    /**
     * extra 允许数组（表单/JSON 对象）或字符串（JSON 文本），拒绝其他类型。
     */
    protected function extraData($value, $rule = '', $data = [], $field = '', $title = '')
    {
        if (is_array($value) || is_string($value)) {
            return true;
        }

        return ':attribute 类型不合法';
    }
}
