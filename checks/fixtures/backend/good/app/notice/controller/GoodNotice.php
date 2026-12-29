<?php

namespace app\notice\controller;

use app\common\lib\Response;
use app\common\lib\Validate;
use support\Request;

/**
 * 正面样例：控制器合规写法。
 * - list 是 PHP 关键字方法名（T_LIST），仍须识别并校验 Validate::check(
 * - array_intersect_key(request()->post(), ...) 属于白名单安全写法，B02 不得误报
 */
class GoodNotice
{
    private $bus;

    private $validate;

    public function __construct()
    {
        $this->bus = new \stdClass();
        $this->validate = new \stdClass();
    }

    public function list(Request $request)
    {
        $data = array_intersect_key(request()->post(), array_flip(['page', 'page_size']));
        Validate::check($data, $this->validate, 'list');

        return Response::success('ok', $this->bus->list($data));
    }
}
