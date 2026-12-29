<?php

namespace app\model\mysql\Ticket;

use think\helper\Str;
use think\Model;

/**
 * 工单模型：status/type 词与整数互转、extra JSON 读写。
 */
class Ticket extends Model
{
    protected $table = 'ticket';

    /**
     * 覆盖父类魔术赋值，让 status/type/extra 赋值立即走 setXxxAttr：
     * think-orm v4 默认到 save() 才调用修改器，赋值后立即读取会拿到未转换的原值。
     */
    public function __set(string $name, $value): void
    {
        $method = 'set' . Str::studly($name) . 'Attr';
        if (method_exists($this, $method)) {
            $value = $this->$method($value);
            $this->setData($name, $value);
            return;
        }

        parent::__set($name, $value);
    }

    /**
     * 状态：int → 可读词。
     */
    public function getStatusAttr($value): string
    {
        $map = config('system.ticket.status', []);

        return $map[$value] ?? '';
    }

    /**
     * 状态：词或 int → int。
     */
    public function setStatusAttr($value): int
    {
        return $this->mapEnumValue($value, 'system.ticket.status', '工单状态不合法');
    }

    /**
     * 类型：int → 可读词。
     */
    public function getTypeAttr($value): string
    {
        $map = config('system.ticket.type', []);

        return $map[$value] ?? '';
    }

    /**
     * 类型：词或 int → int。
     */
    public function setTypeAttr($value): int
    {
        return $this->mapEnumValue($value, 'system.ticket.type', '工单类型不合法');
    }

    /**
     * extra：JSON → 数组；null/空 → []。
     */
    public function getExtraAttr($value): array
    {
        if ($value === null || $value === '') {
            return [];
        }

        if (is_array($value)) {
            return $value;
        }

        $decoded = json_decode((string)$value, true);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * extra：数组或 JSON 字符串 → JSON；null/空 → '[]'（兼容已编码字符串，二次调用幂等）。
     */
    public function setExtraAttr($value): string
    {
        if ($value === null || $value === '') {
            return '[]';
        }

        if (is_array($value)) {
            return json_encode($value, JSON_UNESCAPED_UNICODE);
        }

        if (is_string($value)) {
            $decoded = json_decode($value, true);
            if (is_array($decoded)) {
                return json_encode($decoded, JSON_UNESCAPED_UNICODE);
            }
            return json_encode($value, JSON_UNESCAPED_UNICODE);
        }

        return json_encode($value, JSON_UNESCAPED_UNICODE);
    }

    /**
     * 按 config 映射把词或 int 归一化为 int，非法值抛错。
     */
    private function mapEnumValue($value, string $configKey, string $errorMsg): int
    {
        $map = config($configKey, []);

        if (is_int($value) || (is_string($value) && ctype_digit($value))) {
            $code = (int)$value;
            if (isset($map[$code])) {
                return $code;
            }
            throwExceptionMsg($errorMsg, config('status.error'));
        }

        $words = array_flip($map);
        if (is_string($value) && isset($words[$value])) {
            return (int)$words[$value];
        }

        throwExceptionMsg($errorMsg, config('status.error'));
    }
}
