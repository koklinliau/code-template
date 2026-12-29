<?php
require __DIR__ . '/bootstrap.php';

test('Response::success 结构', function () {
    $res = \app\common\lib\Response::success('OK', ['a' => 1]);
    $body = json_decode($res->getBody(), true);
    assert_same(['msg' => 'OK', 'status' => 1, 'data' => ['a' => 1]], $body);
});

test('throwExceptionMsg 默认 status 走 config status.error', function () {
    assert_throws_http(function () { throwExceptionMsg('坏了'); }, 0, '坏了');
});

test('throwExceptionMsg 指定 status 和 data', function () {
    assert_throws_http(function () { throwExceptionMsg('没登录', config('status.not_login'), ['need_login' => 1]); }, -1, '没登录');
});

test('异常配置走框架处理器，Http::render 能返回平铺结构', function () {
    $handlerClass = config('exception')[''];
    assert_same(true, is_subclass_of($handlerClass, \Webman\Exception\ExceptionHandler::class));
    $handler = new $handlerClass(new \Psr\Log\NullLogger(), false);
    $request = new \Webman\Http\Request("GET / HTTP/1.1\r\nHost: localhost\r\nAccept: application/json\r\n\r\n");
    $res = $handler->render($request, new \app\exception\Http(json_encode(['msg' => '坏了', 'status' => 0, 'data' => ['x' => 1]])));
    $body = json_decode($res->rawBody(), true);
    assert_same(['msg' => '坏了', 'status' => 0, 'data' => ['x' => 1]], $body);
});
