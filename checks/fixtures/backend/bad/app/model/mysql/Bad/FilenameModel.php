<?php

namespace app\model\mysql\Bad;

use think\Model;

/**
 * 反面样例：未写 $table，按文件名对应 filename_model 表（有 status 列），缺访问器（B06）。
 */
// B06：缺 getStatusAttr/setStatusAttr
class FilenameModel extends Model
{
}
