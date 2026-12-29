<?php

namespace app\common\validate;

/**
 * 验证器基类：继承 think\Validate（内置验证器）。
 * think\Validate 通过 method_exists($this, Str::camel($rule)) 优先调用类内同名方法，
 * 所以这里的 string / exists 会覆盖内置规则；自定义规则统一收到 5 个参数。
 */
class BaseValidate extends \think\Validate
{
    protected $action = 'validate';

    protected function string($value, $rule, array $data = [], string $field = '', string $title = '')
    {
        if (!is_string($value)) return multiLang($this->action, 'string');

        return true;
    }

    protected function exists($value, $rule, array $data = [], string $field = '', string $title = '')
    {
        $fields = explode(',', $rule);
        foreach ($fields as $field) {
            if (!isset($data[$field])) return multiLang($this->action, 'exists.fail');
        }

        return true;
    }
}
