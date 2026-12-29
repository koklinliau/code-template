<?php

namespace app\notice\business;

use think\facade\Db;

/**
 * 反面样例：业务层违规（B04 / B09 / B10）。
 */
class BadService
{
    public function badStatus(): void
    {
        // B04：第二个参数写死数字
        throwExceptionMsg('状态不允许', -10);
        // B04：第二个参数不是 config('status.xxx')
        throwExceptionMsg('参数错误', config('system.notice.status'));
    }

    public function createTable(): void
    {
        // B09：业务代码里出现 CREATE TABLE
        Db::execute("CREATE TABLE `bad_table` (`id` INT)");
        // B09：引用的 manipulate 键不存在
        $missing = config('notice.manipulate.not_exist_key');
        // B09：引用的模块 manipulate 配置文件不存在
        $unknown = config('unknown.manipulate.foo');
        // 存在的键（合并 app/notice/config/manipulate.php 后）不应报错
        $ok = config('notice.manipulate.cover.max_count');
    }

    public function nextId(): int
    {
        // B10：用 max('id') 取新 id
        $max = (int)Db::name('bad_record')->max('id');
        $id = $max + 1;
        // B10：SQL 里的 MAX(id)
        $row = Db::query('SELECT MAX(id) FROM bad_record');
        // B10：全限定 \max('id')
        $max2 = (int)\max('id');

        return $id + $max2;
    }
}
