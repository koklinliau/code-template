<?php

namespace app\notice\controller;

use app\common\lib\Response;
use app\common\lib\Validate;
use support\Request;

/**
 * 反面样例：控制器违规（B01 / B02 / B03）。
 */
class BadNotice
{
    private $bus;

    private $validate;

    // B01：构造函数没有给 $this->validate 赋值
    public function __construct()
    {
        $this->bus = new \stdClass();
    }

    // B01：public 接口方法体里没有 Validate::check(
    // B02：request()->post() 直接作为实参传入
    // B03：echo / print / var_dump / json_encode / return json
    public function create(Request $request)
    {
        $data = $this->bus->create(request()->post());

        echo 'debug';
        print 'debug';
        var_dump($data);
        $encoded = json_encode($data);

        return json($encoded);
    }

    // B01：list 是 PHP 关键字（T_LIST），方法体里没有 Validate::check(
    public function list(Request $request)
    {
        $body = (array)$request->post();
        $data = array_intersect_key($body, array_flip(['page', 'page_size']));

        return Response::success('ok', $this->bus->list($data));
    }

    // 合规方法：Validate::check( 正常调用
    public function detail(Request $request)
    {
        $body = (array)$request->post();
        $data = array_intersect_key($body, array_flip(['id']));
        Validate::check($data, $this->validate, 'detail');

        return Response::success('ok', $this->bus->detail($data));
    }
}
