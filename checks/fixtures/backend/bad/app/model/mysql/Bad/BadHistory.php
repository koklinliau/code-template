<?php

namespace app\model\mysql\Bad;

use think\Model;

/**
 * 反面样例：历史模型缺少 addHistory（B07），且缺 action_type 访问器（B06）。
 */
// B07：$table 以 _history 结尾但没有 public function addHistory(
// B06：bad_history 表有 action_type 列，模型缺 getActionTypeAttr/setActionTypeAttr
class BadHistory extends Model
{
    protected $table = 'bad_history';
}
