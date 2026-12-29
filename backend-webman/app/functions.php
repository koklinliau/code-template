<?php

use app\exception\Http;

// 应用公共文件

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
 * 抛出业务异常：由 Http::render 解包成 {msg,status,data} 响应。
 */
function throwExceptionMsg(string $msg, ?int $status = null, array $data = [], array $otherStatus = [], bool $replace = false): never
{
    throw new Http(safeJsonEncode([
        'msg' => translate($msg),
        'status' => $status ?? config('status.error'),
        'data' => $data,
        'other_status' => $otherStatus,
    ]));
}
