<?php
require __DIR__ . '/bootstrap.php';

/**
 * 每个用例前清空工单表与历史表（tests/run.php 同一进程跑全部测试文件，避免用例互相污染）。
 */
function clearTicketTables(): void
{
    \think\facade\Db::table('ticket')->where('id', '>', 0)->delete();
    \think\facade\Db::table('ticket_history')->where('id', '>', 0)->delete();
}

test('提交工单：待接单状态 + 一条 submit 历史', function () {
    clearTicketTables();
    $svc = new \app\ticket\business\TicketService(1, 7);
    $id = $svc->submit(['type' => 1, 'title' => '坏了', 'content' => '开不了机', 'device_no' => 'D-01']);
    $t = \think\facade\Db::table('ticket')->where('id', $id)->find();
    assert_same(1, (int)$t['status']);
    $h = \think\facade\Db::table('ticket_history')->where('ticket_id', $id)->select()->toArray();
    assert_same(1, count($h));
    assert_same(1, (int)$h[0]['action_type']);
    assert_same(7, (int)$h[0]['operator_id']);
});
test('接单 → 完成：状态流转 + 历史按顺序记录', function () {
    clearTicketTables();
    $svc = new \app\ticket\business\TicketService(1, 7);
    $id = $svc->submit(['type' => 1, 'title' => 't', 'content' => 'c', 'device_no' => 'D-01']);
    $svc->accept($id);
    assert_same(2, (int)\think\facade\Db::table('ticket')->where('id', $id)->value('status'));
    $svc->complete($id);
    assert_same(3, (int)\think\facade\Db::table('ticket')->where('id', $id)->value('status'));
    $types = \think\facade\Db::table('ticket_history')->where('ticket_id', $id)->order('id')->column('action_type');
    assert_same([1, 2, 3], array_map('intval', $types));
});
test('重复接单：第二次抛 state_conflict 且不多写历史', function () {
    clearTicketTables();
    $svc = new \app\ticket\business\TicketService(1, 7);
    $id = $svc->submit(['type' => 1, 'title' => 't', 'content' => 'c', 'device_no' => 'D-01']);
    $svc->accept($id);
    assert_throws_http(function () use ($svc, $id) { $svc->accept($id); }, -10, '不允许');
    assert_same(1, \think\facade\Db::table('ticket_history')->where('ticket_id', $id)->where('action_type', 2)->count());
});
test('待接单不能直接完成；已完成不能取消', function () {
    clearTicketTables();
    $svc = new \app\ticket\business\TicketService(1, 7);
    $id = $svc->submit(['type' => 1, 'title' => 't', 'content' => 'c', 'device_no' => 'D-01']);
    assert_throws_http(function () use ($svc, $id) { $svc->complete($id); }, -10);
    $svc->accept($id); $svc->complete($id);
    assert_throws_http(function () use ($svc, $id) { $svc->cancel($id); }, -10);
});
test('取消工单记录原因', function () {
    clearTicketTables();
    $svc = new \app\ticket\business\TicketService(1, 7);
    $id = $svc->submit(['type' => 1, 'title' => 't', 'content' => 'c', 'device_no' => 'D-01']);
    $svc->cancel($id, '不需要了');
    $row = \think\facade\Db::table('ticket_history')->where('ticket_id', $id)->where('action_type', 4)->find();
    assert_same('不需要了', $row['content']);
});
test('详情带历史，action_type 是 config 里的可读词', function () {
    clearTicketTables();
    $svc = new \app\ticket\business\TicketService(1, 7);
    $id = $svc->submit(['type' => 2, 'title' => 't', 'content' => 'c', 'order_no' => 'O-1']);
    $d = $svc->detail($id);
    assert_same('pending', $d['status']);
    assert_same('complaint', $d['type']);
    assert_same('submit', $d['history'][0]['action_type']);
});
test('软删/其他店铺的工单详情查不到', function () {
    clearTicketTables();
    $id = (new \app\ticket\business\TicketService(1, 7))->submit(['type' => 1, 'title' => 't', 'content' => 'c', 'device_no' => 'D-01']);
    assert_throws_http(function () use ($id) { (new \app\ticket\business\TicketService(2, 8))->detail($id); }, 0, '工单不存在');
});
test('列表按状态筛选', function () {
    clearTicketTables();
    $svc = new \app\ticket\business\TicketService(1, 7);
    $a = $svc->submit(['type' => 1, 'title' => 'a', 'content' => 'c', 'device_no' => 'D-01']);
    $svc->submit(['type' => 1, 'title' => 'b', 'content' => 'c', 'device_no' => 'D-02']);
    $svc->accept($a);
    assert_same(1, $svc->list(['page' => 1, 'page_size' => 20, 'status' => 2])['total']);
});
