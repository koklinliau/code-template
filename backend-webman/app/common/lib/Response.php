<?php

namespace app\common\lib;

class Response
{
    public static function success(string $message = 'OK', $data = []): \support\Response
    {
        $result = [
            'msg' => translate($message),
            'status' => config('status.success'),
            'data' => $data,
        ];

        return json($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    }

    public static function error(string $message = 'error', int $status = 0, $data = [], $otherStatus = []): \support\Response
    {
        // 确保 status 不为空
        if ($status === null) throwExceptionMsg('status不能为null', -99);

        $result = [
            'msg' => translate($message),
            'status' => $status,
        ];

        if (!empty($data)) {
            $result['data'] = $data;
        }

        // 用于 needLogin = 1 或权限类附加字段
        if (!empty($otherStatus)) {
            foreach ($otherStatus as $k => $v) {
                $result[$k] = $v;
            }
        }

        return json($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    }
}
