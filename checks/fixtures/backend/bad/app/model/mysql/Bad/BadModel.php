<?php

namespace app\model\mysql\Bad;

use think\Model;

/**
 * 反面样例：bad_record 表有 status / type 列，模型缺访问器（B06）。
 */
// B06：缺 getStatusAttr/setStatusAttr/getTypeAttr/setTypeAttr
class BadModel extends Model
{
    protected $table = 'bad_record';
}
