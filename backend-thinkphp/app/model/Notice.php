<?php

namespace app\model;

use think\helper\Str;
use think\Model;

/**
 * 公告模型：status 词/整数互转、cover JSON 读写、removed 软删标记。
 *
 * 与 webman 版是同一个 topthink/think-orm v4（webman/think-orm 只是包装层），
 * 访问器/修改器与 __set 覆盖写法完全一致；仅命名空间由 app\model\mysql\Notice\Notice 改为 app\model\Notice。
 */
class Notice extends Model
{
    protected $table = 'notice';

    protected $append = ['removed'];

    /**
     * 覆盖父类魔术赋值，仅接管 status/cover 两个修改器，让赋值立即走 setXxxAttr：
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
        $map = config('system.notice.status');

        return $map[$value] ?? '';
    }

    /**
     * 状态：词或 int → int。
     */
    public function setStatusAttr($value): int
    {
        $map = config('system.notice.status', []);
        $words = array_flip($map);

        if (is_int($value) || (is_string($value) && ctype_digit($value))) {
            $status = (int)$value;
            if (isset($map[$status])) {
                return $status;
            }
            throwExceptionMsg('公告状态不合法', config('status.error'));
        }

        if (is_string($value) && isset($words[$value])) {
            return (int)$words[$value];
        }

        throwExceptionMsg('公告状态不合法', config('status.error'));
    }

    /**
     * 封面图列表：JSON → 数组；null/空 → []。
     */
    public function getCoverAttr($value): array
    {
        if ($value === null || $value === '') {
            return [];
        }

        if (is_array($value)) {
            return array_values($value);
        }

        $decoded = json_decode((string)$value, true);

        return is_array($decoded) ? array_values($decoded) : [];
    }

    /**
     * 封面图列表：数组 → JSON（同时兼容已编码字符串，便于 save() 二次调用幂等）。
     */
    public function setCoverAttr($value): string
    {
        if (is_array($value)) {
            return json_encode(array_values($value), JSON_UNESCAPED_UNICODE);
        }

        if ($value === null || $value === '') {
            return '[]';
        }

        if (is_string($value)) {
            $decoded = json_decode($value, true);
            if (is_array($decoded)) {
                return json_encode(array_values($decoded), JSON_UNESCAPED_UNICODE);
            }
            return json_encode([$value], JSON_UNESCAPED_UNICODE);
        }

        return '[]';
    }

    /**
     * 软删标记：remove_time 非 null 即已删除。
     */
    public function getRemovedAttr($value, $data): bool
    {
        return isset($data['remove_time']) && $data['remove_time'] !== null;
    }
}
