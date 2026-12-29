<?php

namespace app\common\validate;

class BaseValidate extends \yzh52521\validate\Validate
{
    protected $action = 'validate';

    protected function string($value, $rule, $data = [])
    {
        if (!is_string($value)) return multiLang($this->action, 'string');

        return true;
    }

    protected function exists($value, $rule, $data = [])
    {
        $fields = explode(',', $rule);
        foreach ($fields as $field) {
            if (!isset($data[$field])) return multiLang($this->action, 'exists.fail');
        }

        return true;
    }
}
