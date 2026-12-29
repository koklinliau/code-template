<?php
require __DIR__ . '/bootstrap.php';

test('manipulate 覆盖文件合并生效', function () {
    assert_same(3, config('notice.manipulate.cover.max_count'));
    assert_same(2097152, config('notice.manipulate.cover.max_size'));
    assert_same(20, config('notice.manipulate.list.page_size'));
});
test('ticket manipulate 存在', function () {
    assert_same(20, config('ticket.manipulate.list.page_size'));
});
test('system 枚举齐全', function () {
    assert_same('online', config('system.notice.status.1'));
    assert_same('cancelled', config('system.ticket.status.4'));
    assert_same('complaint', config('system.ticket.type.2'));
    assert_same('accept', config('system.ticket.action_type.2'));
});
