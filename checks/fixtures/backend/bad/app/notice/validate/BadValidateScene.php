<?php

namespace app\notice\validate;

use app\common\validate\BaseValidate;

/**
 * 反面样例：继承了 BaseValidate 但缺少 $scene（B05）。
 */
// B05：缺少 $scene
class BadValidateScene extends BaseValidate
{
    protected $rule = [
        'id' => 'require|integer',
    ];
}
