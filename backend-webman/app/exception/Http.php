<?php

namespace app\exception;

use support\exception\BusinessException;
use Webman\Http\Request;
use Webman\Http\Response;

class Http extends BusinessException
{
    public function render(Request $request): ?Response
    {
        // 业务异常（throwExceptionMsg）的 message 是序列化的 {msg,status,data,other_status}：
        // 统一解包成平铺结构返回，前端只认 res.data.status / res.data.msg（与 Response::success 同构）。
        $message = json_decode($this->getMessage(), true) ?: [];
        $res = [
            'msg'    => $message['msg'] ?? $this->getMessage(),
            'status' => $message['status'] ?? 0,
        ];
        if (isset($message['data'])) $res['data'] = $message['data'];
        if (!empty($message['other_status'])) $res = array_merge($res, $message['other_status']);

        // json 请求返回 json 数据
        if ($request->expectsJson()) {
            return json($res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        }

        // 非 json 请求则返回一个页面
        return new Response(200, [], json_encode($res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE));
    }
}
