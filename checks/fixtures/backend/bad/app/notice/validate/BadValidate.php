<?php

namespace app\notice\validate;

/**
 * 反面样例：验证器未继承 BaseValidate，且缺少 $scene（B05）。
 */
// B05：未 extends BaseValidate，且类里没有 $scene
class BadValidate
{
    protected $rule = [
        'title' => 'require|string',
    ];
}
