<?php

namespace app\ticket\controller;

use app\common\lib\Response;
use app\common\lib\Validate;
use app\ticket\business\TicketService;
use app\ticket\validate\TicketValidate;
use support\Request;

class Ticket
{
    private const FIELDS_LIST = ['page', 'page_size', 'status', 'type'];
    private const FIELDS_SUBMIT = ['type', 'title', 'content', 'device_no', 'order_no', 'extra'];
    private const FIELDS_ID = ['id'];
    private const FIELDS_CANCEL = ['id', 'reason'];

    /**
     * @var TicketService
     */
    private $bus;

    /**
     * @var TicketValidate
     */
    private $validate;

    public function __construct()
    {
        // 模板暂未提供 Auth 中间件/IdResolver；真实项目由登录态把 shop_id、operator_id 写入 session
        $session = request()->session();
        $shopId = (int)$session->get('shop_id', 0);
        $operatorId = (int)$session->get('operator_id', 0);

        $this->bus = new TicketService($shopId, $operatorId);
        $this->validate = new TicketValidate();
    }

    public function submit(Request $request)
    {
        $body = (array)$request->post();
        $data = array_intersect_key($body, array_flip(self::FIELDS_SUBMIT));
        Validate::check($data, $this->validate, 'submit');

        $id = $this->bus->submit($data);

        return Response::success('提交成功', ['id' => $id]);
    }

    public function accept(Request $request)
    {
        $body = (array)$request->post();
        $data = array_intersect_key($body, array_flip(self::FIELDS_ID));
        Validate::check($data, $this->validate, 'accept');

        $this->bus->accept((int)$data['id']);

        return Response::success('接单成功');
    }

    public function complete(Request $request)
    {
        $body = (array)$request->post();
        $data = array_intersect_key($body, array_flip(self::FIELDS_ID));
        Validate::check($data, $this->validate, 'complete');

        $this->bus->complete((int)$data['id']);

        return Response::success('完成成功');
    }

    public function cancel(Request $request)
    {
        $body = (array)$request->post();
        $data = array_intersect_key($body, array_flip(self::FIELDS_CANCEL));
        Validate::check($data, $this->validate, 'cancel');

        $reason = isset($data['reason']) && is_string($data['reason']) ? $data['reason'] : '';
        $this->bus->cancel((int)$data['id'], $reason);

        return Response::success('取消成功');
    }

    public function list(Request $request)
    {
        $body = (array)$request->post();
        $data = array_intersect_key($body, array_flip(self::FIELDS_LIST));
        Validate::check($data, $this->validate, 'list');

        return Response::success('ok', $this->bus->list($data));
    }

    public function detail(Request $request)
    {
        $body = (array)$request->post();
        $data = array_intersect_key($body, array_flip(self::FIELDS_ID));
        Validate::check($data, $this->validate, 'detail');

        return Response::success('ok', $this->bus->detail((int)$data['id']));
    }
}
