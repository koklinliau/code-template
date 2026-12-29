<?php
require __DIR__ . '/bootstrap.php';

/**
 * 每个用例前清空公告表与测试上传产物（tests/run.php 同一进程跑全部测试文件，避免用例互相污染）。
 */
function clearNoticeTable(): void
{
    \think\facade\Db::table('notice')->where('id', '>', 0)->delete();

    $uploadDir = BASE_PATH . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'notice';
    foreach (glob($uploadDir . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
        if (is_file($file)) {
            unlink($file);
        }
    }
}

test('新增公告：状态默认上架，多余字段被忽略', function () {
    clearNoticeTable();
    $svc = new \app\notice\business\NoticeService(1, 7);
    $id = $svc->create(['title' => '停水通知', 'content' => '明天停水', 'id' => 999, 'status' => 2, 'remove_time' => '2020-01-01']);
    $row = \think\facade\Db::table('notice')->where('id', $id)->find();
    assert_same(1, (int)$row['status']);
    assert_same(null, $row['remove_time']);
    assert_same(true, $id !== 999);
});
test('模型访问器：status 读写词，cover JSON 读写', function () {
    clearNoticeTable();
    $m = new \app\model\mysql\Notice\Notice();
    $m->status = 'offline';
    assert_same(2, $m->getData('status'));
    $m->status = 1;
    assert_same('online', $m->status);
    $m->cover = ['a.jpg', 'b.jpg'];
    assert_same(['a.jpg', 'b.jpg'], $m->cover);
});
test('新增公告：缺 title 抛校验错误', function () {
    clearNoticeTable();
    $svc = new \app\notice\business\NoticeService(1, 7);
    $v = new \app\notice\validate\NoticeValidate();
    assert_throws_http(function () use ($v) {
        $data = ['content' => 'x'];
        \app\common\lib\Validate::check($data, $v, 'create');
    }, 0, 'title');
});
test('编辑公告：不存在抛业务错误', function () {
    clearNoticeTable();
    $svc = new \app\notice\business\NoticeService(1, 7);
    assert_throws_http(function () use ($svc) { $svc->update(9999, ['title' => 't', 'content' => 'c']); }, 0, '公告不存在');
});
test('软删公告：列表与详情都查不到', function () {
    clearNoticeTable();
    $svc = new \app\notice\business\NoticeService(1, 7);
    $id = $svc->create(['title' => 't', 'content' => 'c']);
    $svc->delete($id);
    $row = \think\facade\Db::table('notice')->where('id', $id)->find();
    assert_same(true, $row['remove_time'] !== null);
    $res = $svc->list(['page' => 1, 'page_size' => 20]);
    assert_same(0, $res['total']);
    assert_throws_http(function () use ($svc, $id) { $svc->detail($id); }, 0, '公告不存在');
});
test('列表按 shop_id 隔离', function () {
    clearNoticeTable();
    (new \app\notice\business\NoticeService(1))->create(['title' => 'a', 'content' => 'c']);
    (new \app\notice\business\NoticeService(2))->create(['title' => 'b', 'content' => 'c']);
    $res = (new \app\notice\business\NoticeService(1))->list(['page' => 1, 'page_size' => 20]);
    assert_same(1, $res['total']);
    assert_same('a', $res['list'][0]['title']);
});
test('上传封面：超过 manipulate max_count 被拒', function () {
    clearNoticeTable();
    $svc = new \app\notice\business\NoticeService(1, 7);
    $base = tempnam(sys_get_temp_dir(), 'cover');
    $tmp = $base . '.jpg';
    @unlink($base);
    file_put_contents($tmp, str_repeat('a', 10));
    $id = $svc->create(['title' => 't', 'content' => 'c']);
    for ($i = 0; $i < 3; $i++) { $svc->uploadCover(['id' => $id, 'tmp_name' => $tmp, 'name' => "c$i.jpg", 'size' => 10]); }
    assert_throws_http(function () use ($svc, $id, $tmp) {
        $svc->uploadCover(['id' => $id, 'tmp_name' => $tmp, 'name' => 'c4.jpg', 'size' => 10]);
    }, 0, '最多');
    @unlink($tmp);
});
test('上传封面：超过 manipulate max_size 被拒', function () {
    clearNoticeTable();
    $svc = new \app\notice\business\NoticeService(1, 7);
    $id = $svc->create(['title' => 't', 'content' => 'c']);
    assert_throws_http(function () use ($svc, $id) {
        $svc->uploadCover(['id' => $id, 'tmp_name' => '/tmp/x.jpg', 'name' => 'x.jpg', 'size' => 2 * 1024 * 1024 + 1]);
    }, 0, '大小');
});
