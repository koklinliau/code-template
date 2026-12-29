<?php

namespace app\notice\controller;

use app\common\lib\Response;
use app\common\lib\Validate;
use app\notice\business\NoticeService;
use app\notice\validate\NoticeValidate;
use think\Exception;
use think\exception\FileException;
use think\facade\Session;
use think\file\UploadedFile;
use think\Request;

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
        // 模板暂未提供 Auth 中间件/IdResolver；真实项目由登录态把 shop_id、operator_id 写入 session。
        // ThinkPHP 8 读 session 前需启用 \think\middleware\SessionInit 中间件（已挂在 notice 路由组上）。
        $shopId = (int)Session::get('shop_id', 0);
        $operatorId = (int)Session::get('operator_id', 0);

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

        // ThinkPHP 的 Request::file() 在上传出错（如超过 upload_max_filesize）时会抛 think\Exception，
        // 上传成功但临时文件不存在时 UploadedFile 构造会抛 think\exception\FileException（继承 RuntimeException），
        // 这里一并捕获转成业务错误；webman 版是取到 UploadFile 后检查 getUploadErrorCode()。
        try {
            $uploaded = $request->file('cover');
        } catch (Exception | FileException $e) {
            $uploaded = null;
        }

        if (!$uploaded instanceof UploadedFile || !$uploaded->isValid()) {
            throwExceptionMsg('请上传封面图', config('status.error'));
        }

        $file = [
            'id'       => (int)$data['id'],
            'tmp_name' => $uploaded->getPathname(),
            'name'     => $uploaded->getOriginalName(),
            'size'     => $uploaded->getSize(),
        ];

        return Response::success('上传成功', $this->bus->uploadCover($file));
    }
}
