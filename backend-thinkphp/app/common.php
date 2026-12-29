<?php

// 应用公共文件（ThinkPHP 8 在 App::load() 中自动 include app/common.php，无需注册 composer autoload）

use app\common\lib\Response;
use think\exception\HttpResponseException;

/**
 * 文字翻译（样板无多语言，原样返回）
 */
function translate(string $message): string
{
    return $message;
}

/**
 * 多语言文案 key 占位实现（样板无多语言，返回 action.key 占位文案）
 */
function multiLang(string $action, string $key): string
{
    return $action . '.' . $key;
}

/**
 * 容错 JSON 编码：遇非法 UTF-8 字节用 U+FFFD 替换，绝不返回 false。
 */
function safeJsonEncode($data, int $flags = 0): string
{
    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | $flags);
    return $json === false ? '{"msg":"响应编码失败","status":-1,"data":[]}' : $json;
}

/**
 * 抛出业务异常：ThinkPHP 里直接构造好 Response 塞进 HttpResponseException，
 * 框架的 think\exception\Handle::render() 会原样输出（webman 版是抛 Http + Http::render 解包 JSON 字符串）。
 */
function throwExceptionMsg(string $msg, ?int $status = null, array $data = [], array $otherStatus = [], bool $replace = false): never
{
    throw new HttpResponseException(Response::error($msg, $status ?? (int)config('status.error'), $data, $otherStatus));
}
