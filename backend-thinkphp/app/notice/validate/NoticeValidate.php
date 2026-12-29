<?php

namespace app\notice\validate;

use app\common\validate\BaseValidate;

class NoticeValidate extends BaseValidate
{
    protected $rule = [
        'title'        => 'require|requireTitle|string|max:100',
        'content'      => 'require|string',
        'status'       => 'in:1,2',
        'sort'         => 'integer|egt:0',
        'id'           => 'require|integer|gt:0',
        'page'         => 'integer|egt:1',
        'page_size'    => 'integer|between:1,100',
        'keyword'      => 'string',
    ];

    protected $scene = [
        'list'   => ['page', 'page_size', 'status', 'keyword'],
        'detail' => ['id'],
        'create' => ['title', 'content', 'status', 'sort'],
        'update' => ['id', 'title', 'content', 'status', 'sort'],
        'delete' => ['id'],
    ];

    /**
     * 标题非空校验：去除首尾空白后长度必须大于 0。
     * think\Validate 调用自定义规则时会依次传 $value, $rule, $data, $field, $title。
     */
    protected function requireTitle($value, $rule = '', $data = [], $field = '', $title = '')
    {
        if (!is_string($value) || trim($value) === '') {
            return ':attribute 不能为空';
        }

        return true;
    }
}
