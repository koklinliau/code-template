<?php

namespace app\notice\controller;

use app\common\lib\Response;
use app\common\lib\Validate;
use app\notice\business\NoticeService;
use app\notice\validate\NoticeValidate;
use support\Request;

class Notice
{
    private const FIELDS_LIST = ['page', 'page_size', 'status', 'keyword'];
    private const FIELDS_CREATE = ['title', 'content', 'status', 'sort'];
    private const FIELDS_UPDATE = ['id', 'title', 'content', 'status', 'sort'];
    private const FIELDS_DETAIL = ['id'];
    private const FIELDS_DELETE = ['id'];

    /**
     * @var NoticeService
     */
    private $bus;

    /**
     * @var NoticeValidate
     */
    private $validate;

    public function __construct()
    {
        $session = request()->session();
        $shopId = (int)$session->get('shop_id', 0);
        $operatorId = (int)$session->get('operator_id', 0);

        $this->bus = new NoticeService($shopId, $operatorId);
        $this->validate = new NoticeValidate();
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
        $data = array_intersect_key($body, array_flip(self::FIELDS_DETAIL));
        Validate::check($data, $this->validate, 'detail');

        return Response::success('ok', $this->bus->detail((int)$data['id']));
    }

    public function create(Request $request)
    {
        $body = (array)$request->post();
        $data = array_intersect_key($body, array_flip(self::FIELDS_CREATE));
        Validate::check($data, $this->validate, 'create');

        $id = $this->bus->create($data);

        return Response::success('创建成功', ['id' => $id]);
    }

    public function update(Request $request)
    {
        $body = (array)$request->post();
        $data = array_intersect_key($body, array_flip(self::FIELDS_UPDATE));
        Validate::check($data, $this->validate, 'update');

        $this->bus->update((int)$data['id'], $data);

        return Response::success('更新成功');
    }

    public function delete(Request $request)
    {
        $body = (array)$request->post();
        $data = array_intersect_key($body, array_flip(self::FIELDS_DELETE));
        Validate::check($data, $this->validate, 'delete');

        $this->bus->delete((int)$data['id']);

        return Response::success('删除成功');
    }

    public function uploadCover(Request $request)
    {
        $body = (array)$request->post();
        $data = array_intersect_key($body, array_flip(self::FIELDS_DETAIL));
        Validate::check($data, $this->validate, 'detail');

        $uploaded = $request->file('cover');
        if (!$uploaded) {
            throwExceptionMsg('请上传封面图', config('status.error'));
        }

        $file = [
            'id'       => (int)$data['id'],
            'tmp_name' => $uploaded->getPathname(),
            'name'     => $uploaded->getUploadName(),
            'size'     => $uploaded->getSize(),
        ];

        return Response::success('上传成功', $this->bus->uploadCover($file));
    }
}
