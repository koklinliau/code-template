<?php

namespace app\common\lib;

class Response
{
    /**
     * JSON 输出参数：中文不转义、斜杠不转义、非法 UTF-8 替换成 U+FFFD（与 webman 版一致）。
     */
    private const JSON_OPTIONS = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE;

    public static function success(string $message = 'OK', $data = []): \think\response\Json
    {
        $result = [
            'msg' => translate($message),
            'status' => config('status.success'),
            'data' => $data,
        ];

        return json($result, 200, [], ['json_encode_param' => self::JSON_OPTIONS]);
    }

    public static function error(string $message = 'error', int $status = 0, $data = [], $otherStatus = []): \think\response\Json
    {
        $result = [
            'msg' => translate($message),
            'status' => $status,
            // 恒带 data 键（与 webman 版 throwExceptionMsg → Http::render() 的失败响应同构）
            'data' => $data,
        ];

        // 用于 needLogin = 1 或权限类附加字段
        if (!empty($otherStatus)) {
            foreach ($otherStatus as $k => $v) {
                $result[$k] = $v;
            }
        }

        return json($result, 200, [], ['json_encode_param' => self::JSON_OPTIONS]);
    }
}
