<?php
require __DIR__ . '/bootstrap.php';

/**
 * 工厂测试专用清表（独立于 ticket_test.php 的清表函数，避免同进程重名）。
 */
function clearTicketFactoryTables(): void
{
    \think\facade\Db::table('ticket')->where('id', '>', 0)->delete();
    \think\facade\Db::table('ticket_history')->where('id', '>', 0)->delete();
}

test('工厂按类型返回对应子类', function () {
    clearTicketFactoryTables();
    assert_same(true, \app\ticket\business\TicketFactory::create(1) instanceof \app\ticket\business\RepairTicket);
    assert_same(true, \app\ticket\business\TicketFactory::create(2) instanceof \app\ticket\business\ComplaintTicket);
});
test('工厂未知类型抛业务错误不是 500', function () {
    clearTicketFactoryTables();
    assert_throws_http(function () { \app\ticket\business\TicketFactory::create(99); }, 0, '工单类型不合法');
});
test('维修工单缺设备编号被拒且不落库', function () {
    clearTicketFactoryTables();
    $svc = new \app\ticket\business\TicketService(1, 7);
    assert_throws_http(function () use ($svc) { $svc->submit(['type' => 1, 'title' => 't', 'content' => 'c']); }, 0, '设备编号');
    assert_same(0, \think\facade\Db::table('ticket')->count());
});
test('投诉工单缺订单号被拒；提交后只保留本类型字段', function () {
    clearTicketFactoryTables();
    $svc = new \app\ticket\business\TicketService(1, 7);
    assert_throws_http(function () use ($svc) { $svc->submit(['type' => 2, 'title' => 't', 'content' => 'c']); }, 0, '订单号');
    $id = $svc->submit(['type' => 2, 'title' => 't', 'content' => 'c', 'order_no' => ' O-1 ', 'device_no' => 'D-X']);
    $row = \think\facade\Db::table('ticket')->where('id', $id)->find();
    assert_same('O-1', $row['order_no']);
    assert_same('', $row['device_no']);
});
