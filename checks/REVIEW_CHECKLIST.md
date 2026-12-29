# AI 复审清单

给代码审查用的对照表：每条规则写清「查什么、怎么查、反面长什么样」。静态检查脚本能抓到的，以脚本输出为准；脚本抓不到的（比如数字写死、拼响应 JSON），按「人工复审项」逐条看代码。

- 后端规则 `B01`–`B10`：对应 `checks/check-backend.php`，只适用于 webman 目录（`backend-webman` 这类结构，`app/<模块>/controller` 等）；`backend-thinkphp` 写法不同，不要对该目录运行脚本（硬跑会因配置加载方式不同误报 B09），按本清单人工复核。
- 数据库规范十条：对应设计文档 §3.6，其中大部分由 `B08`、`B09`、`B06`、`B07`、`B10` 覆盖，其余看 DDL 文档与表结构。
- 前端规则 `F01`–`F06`：对应 `checks/check-frontend.mjs`，扫描 `pages/**/*.vue` 与 `components/**/*.vue`（`F05` 只查 `pages/` 下的文件名）。

## 一、后端规则（B01–B10，`checks/check-backend.php`）

| 规则 ID | 规则一句话 | 怎么查 | 反面例子一句话 |
|---|---|---|---|
| B01 | 控制器构造函数必须给 `$this->validate` 赋值，每个 public 接口方法里都要调用 `Validate::check(` | 脚本 B01（扫 `app/<模块>/controller/*.php`，跳过 `app/common/` 和 `__` 开头的方法） | 控制器没有验证器，方法里拿到参数就直接调业务层。 |
| B02 | 控制器不得把 `request()->post()` / `get()` / `all()` 或 `$request->post()` 等直接当实参传给别的函数 | 脚本 B02（`array_intersect_key(request()->post(), ...)` 作为第一参的白名单写法豁免） | `$this->service->create(request()->post())`，把整包原始请求直接塞进业务层。 |
| B03 | 控制器不得用 `echo` / `print` / `var_dump` / `json_encode(` / `return json(`，返回只能走 `Response::success` / `Response::error` | 脚本 B03（扫 `app/<模块>/controller/*.php`） | 控制器里 `echo` 调试、`return json_encode($data)` 自己拼返回。 |
| B04 | `throwExceptionMsg(` 第二个参数必须是 `config('status.xxx')`，状态码不许写死数字 | 脚本 B04（扫 `app/` 下业务代码，跳过 `app/common/`） | `throwExceptionMsg('状态不允许', -10)` 或传 `config('system.xxx')` 而不是 `config('status.xxx')`。 |
| B05 | 验证器类必须 `extends BaseValidate`，且同时定义 `$rule` 和 `$scene` 属性 | 脚本 B05（扫 `app/<模块>/validate/*.php`） | 验证器只写了 `$rule` 没写 `$scene`，或者直接继承框架 `Validate` 绕过基类。 |
| B06 | `app/model/mysql/` 下的模型，对应表有 `status` / `type` / `action_type` 列时，必须同时有 `getXxxAttr` 和 `setXxxAttr` | 脚本 B06（表名取模型 `$table`，没有则按文件名转 snake_case；DDL 取同项目根 `sql_version/*.sql`） | 表里有 `status` 列，模型只裸着，不写 `getStatusAttr` / `setStatusAttr` 做枚举映射。 |
| B07 | `$table` 以 `_history` 结尾的模型必须有 `public function addHistory(` | 脚本 B07（扫 `app/model/mysql/`） | 历史表模型只有表名，没有统一写历史的 `addHistory` 入口。 |
| B08 | `sql_version/*.sql` 的 DDL 要守规范：表名单数 snake_case；时间列 `DATETIME(4)`；不用 `created_at/updated_at` 和 `is_deleted/deleted/active`；金额不用 `DECIMAL/VARCHAR`；关联列要进索引；不出现 `_legacy` 索引和 `permission_id char(1)`；不出现 `*_raw`+`*_kind`+子表并存或 `value_text/int/float/bool/json` 五列并存 | 脚本 B08（扫 `sql_version/*.sql`，逐表逐列判定）；引擎/字符集、复合索引顺序、唯一约束是否齐全仍要人工看 DDL | `notices` 复数表名、`created_at DATETIME`、`price DECIMAL(10,2)`、`shop_id` 没建索引。 |
| B09 | `app/` 下不得出现 `CREATE TABLE`；`config('<模块>.manipulate.xxx')` 引用的键必须在 `config/<模块>/manipulate.php`（合并 `app/<模块>/config/manipulate.php` 后）里真实存在 | 脚本 B09（扫 `app/` 下 `.php`，会静态解析两个 manipulate 配置文件并合并） | 业务层里 `Db::execute('CREATE TABLE ...')` 临时建表，或读了一个配置里根本没写的 `config('notice.manipulate.xxx')`。 |
| B10 | `app/` 下不得用 `max('id')` / `MAX(id)` 取新 id，新 id 走自增主键或数据库生成 | 脚本 B10（扫 `app/` 下 `.php`，识别字符串里的 `MAX(id)` 和 PHP 里的 `max('id')` / `\max('id')`） | `$id = (int)Db::name('x')->max('id') + 1;` 手工分配主键。 |

## 二、数据库规范十条（设计文档 §3.6）

| 规范 ID | 规则一句话 | 怎么查 | 反面例子一句话 |
|---|---|---|---|
| DB1 | 表与命名：InnoDB、utf8mb4；表名单数 snake_case、不加模块前缀；子表用 `父表单数_子含义`；主键 `INT UNSIGNED AUTO_INCREMENT`（大表用 BIGINT）；多租户带 `shop_id` 且作联合索引第一列、唯一键包含 `shop_id`；禁止业务代码手工 `max(id)+1` | 脚本 B08 查表名单复数/关联列有无索引、B10 查 `max(id)`；人工看 DDL 的 ENGINE/字符集、主键类型、`shop_id` 是否在联合索引第一列和唯一键里 | 表名 `notice_list` 带模块前缀或 `notices` 复数；多租户表没有 `shop_id` 索引。 |
| DB2 | 时间统一 `create_time DATETIME(4) NOT NULL`、`update_time DATETIME(4) NOT NULL` 存 UTC（历史表只需 `create_time`）；不混用 `created_at/updated_at`，不用 VARCHAR/INT 存时间；业务时间也用 `DATETIME(4)` UTC 存、展示时按店铺时区转 | 脚本 B08 查时间列缺失、类型不是 `DATETIME(4)`、出现 `created_at/updated_at` 或 `*_time`/`*_at` 用 VARCHAR/INT；人工看业务代码是否误按本地时区存时间 | 表里写 `created_at DATETIME`，或 `create_time VARCHAR(20)` 存字符串时间。 |
| DB3 | 软删统一 `remove_time DATETIME(4) DEFAULT NULL`（NULL 表示未删），不许 `is_deleted` / `deleted` / `active` 多套并存；对外需要「是否删除」时在模型里出虚拟字段或查询 scope | 脚本 B08 查 `is_deleted` / `deleted` / `active` 列；人工看业务查询是否按 `remove_time IS NULL` 过滤、模型是否有 `getRemovedAttr` 这类读取出口 | 表里同时有 `remove_time` 和 `is_deleted`，一处改一处忘。 |
| DB4 | 状态与枚举列存数字码，含义写在 `config/system.php`（或模块 config）里，模型用 `getXxxAttr` / `setXxxAttr` 映射；同一概念只允许一套枚举；合法范围用配置常量或验证器约束，不靠列注释 | 脚本 B06 查模型是否有对应访问器；人工看 `config/system.php` 是否登记了映射、验证器 `in:` 范围是否与 config 一致、有没有同一概念两套枚举 | 状态列只在注释里写「1=在线 2=下线」，代码里到处写 `1` / `2`，没有 config 和访问器。 |
| DB5 | 金额一律整数最小货币单位（分），用 BIGINT/INT；不用 DECIMAL/VARCHAR；同一项目不许一半整数一半字符串 | 脚本 B08 查列名含 `price`/`amount`/`fee`/`money` 且类型为 DECIMAL/VARCHAR；人工看代码里金额有没有做浮点运算或按元存 | 金额列 `price DECIMAL(10,2)`，PHP 里再 `* 100` 换算成比较用。 |
| DB6 | 需要查询、筛选、统计、排序的字段必须拆普通列或子表；只有整块读写的配置/快照/展示数据才用 JSON/TEXT，且模型里 `getXxxAttr` / `setXxxAttr` 编解码；禁止「规范子表 + `*_raw` 原文 + `*_kind` 标志」三份并存，禁止 `value_text/int/float/bool/json` 五列值类型 EAV | 脚本 B08 查同表 `*_raw` + `*_kind` 且有同前缀子表、以及五个 `value_*` 列同时存在；人工看 JSON 列是否真的只整块读写、模型有没有编解码访问器 | 一张表既有 `sku_detail` 子表，又在主表存 `sku_raw` 字符串加 `sku_kind` 标志。 |
| DB7 | 不建外键；所有关联列（`shop_id`、`xxx_id`、`row_key`、单号列）必须建索引；组合查询按最左前缀建联合索引；唯一约束 `uk_` 前缀、普通索引 `idx_` 前缀；不保留 `*_legacy` 重复索引 | 脚本 B08 查 `*_id`/`shop_id`/`*_no`/`row_key` 是否出现在某个 KEY/UNIQUE KEY（任意位置即可）以及索引名 `_legacy` 结尾；人工看是否建了外键、索引前缀、联合索引顺序是否匹配查询条件 | `shop_id` 列有值但没有任何索引；或留着 `idx_shop_id_legacy` 和同名新索引并存。 |
| DB8 | 权限：权威数据在 MariaDB 表（`role` / `role_permission_relation` / `permission` 或简化版 `role_permission`），缓存可用 file / MariaDB / Redis 任一、不绑定 Redis；权限码用有意义的字符串或配置常量，不用 `char(1)`；不把 JSON 布尔对象当权威权限数据。SKU：维度表 + 值表 + 组合明细表，每张子表有唯一约束（如 `(sku_row_id, dim_key)`），不把 SKU 整体存 JSON 数组当唯一来源 | 脚本 B08 查 `permission_id char(1)` 与关联列索引；人工看 DDL 里权限表结构、子表唯一约束是否真的建了、有没有把权限/SKU 整块存 JSON 当唯一来源；详见 `backend-webman/docs/SKU与权限.md` | 权限表只有一个 `permissions JSON` 列存 `{"add":true}`；SKU 组合只在一个 `sku_json` 字段里。 |
| DB9 | 历史表统一命名 `{域}_history`，结构一致（id、对象 id、action_type、操作人、变更内容、create_time），模型带 `addHistory()`，`action_type` 用 config 映射 | 脚本 B07 查 `_history` 模型有没有 `addHistory(`、B06 查 `action_type` 列是否有访问器、B08 查 `_history` 表只要求 `create_time DATETIME(4)`；人工看字段是否齐全、config 是否有 `action_type` 映射 | 历史表叫 `ticket_log`，字段叫 `op` / `desc`，模型没有 `addHistory()`。 |
| DB10 | DDL 版本化放 `sql_version/vN_xxx.sql`（或 `sql/NNN_xxx.sql`），每版一个文件、能回答「线上是第几版」，改表与回滚成对；运行时业务代码里不 `CREATE TABLE`；每个模块带 `docs/DB_SCHEMA-<模块>.md`（表、字段、索引、状态码、与 config 对应）；前端本地 SQLite 同样版本化迁移、列名 snake_case、时间统一一种格式、JSON 列写清「只存不查」 | 脚本 B09 查 `app/` 下有没有 `CREATE TABLE`；人工看 `sql_version/` 是否版本递增且与 `docs/DB_SCHEMA-<模块>.md` 同步、有没有回滚说明、前端本地库迁移是否版本化 | 新表直接在控制器里 `CREATE TABLE IF NOT EXISTS`；或改了表结构没加 `v2_*.sql`、没更新 DB_SCHEMA 文档。 |

## 三、前端规则（F01–F06，`checks/check-frontend.mjs`）

| 规则 ID | 规则一句话 | 怎么查 | 反面例子一句话 |
|---|---|---|---|
| F01 | 页面/组件（`pages/**/*.vue`、`components/**/*.vue`）不得出现 `uni.request`，请求统一经 `common/api/client.js` 出口 | 脚本 F01（跳过整行注释，去掉行尾注释和 HTML 注释后匹配 `uni.request`） | 页面 `load()` 里直接 `uni.request({ url: '/api/notice/list' })`。 |
| F02 | 页面/组件不得出现 `/api/` 字符串字面量，接口地址只写在 `common/api/api.js`；import/require/from 行不算 | 脚本 F02（提取字符串字面量后判断是否含 `/api/`，跳过 `^import`、`require(...)`、`from '...'` 语句行） | 页面里写 `url: '/notice/api/notice/list'`，地址散落各处。 |
| F03 | 页面/组件模板表达式与 `<script>` 里不得对 status 变量做数字比较（`=== 1`、`!== 2`、`== -1` 等，含 `item.status`、`item['status']` 写法），必须用 `common/api/status.js` 导出的常量 | 脚本 F03（扫 `<template>` 的指令属性/`{{ }}` 表达式 + `<script>`，不扫 `<style>`；左右两侧都查，变量名以 status 结尾） | `v-if="item.status === 1"` 或 `if (item.status === 1) return 'online'`。 |
| F04 | 页面/组件模板表达式与 `<script>` 里不得出现业务计算（`* 100`、`/ 100`、`* quantity`、与金额变量同行的 `.toFixed(`），必须放 `common/models/` | 脚本 F04（扫 `<template>` 表达式 + `<script>`；金额变量名按驼峰拆词识别 `price`/`amount`/`fee`/`total` 等及中文「金额/价格/费用」） | 模板里 `{{ item.price / 100 }}`、脚本里 `item.price.toFixed(2)`、`item.quantity * 1`。 |
| F05 | `pages/` 下 `.vue` 文件名必须短横线小写，匹配 `^[a-z][a-z0-9-]*\.vue$`（不允许大写字母、下划线） | 脚本 F05（只查 `pages/` 下 `.vue` 的 basename，不查目录名） | 页面叫 `ListPage.vue` 或 `list_page.vue`。 |
| F06 | `<style>` 选择器与模板 `class` / `:class` 中，除框架类（`diygw-` 前缀、`flex`、`row`、`col`、`center`、`between`）外的新类名必须短横线小写（不允许 camelCase、下划线） | 脚本 F06（扫 `<template>` 静态 `class`、`:class`/`v-bind:class` 对象键/字符串、`<style>` 里的 `.className` 选择器） | `<view class="noticePage">`、`.notice_bad { ... }`。 |

## 四、人工复审项

脚本查不出来、或只能查一半的，逐条看本次改动的代码：

- **权限判断不写死角色 id**：不许在控制器/业务层里写 `$roleId === 1`、`$roleId == 2` 这种硬编码判断；权限判断统一走权限入口（如 `checkPermission(int $roleId, string $code): bool`），权限码用字符串或配置常量，数据从权限表 + 缓存读（详见 `backend-webman/docs/SKU与权限.md`）。
- **SKU 组合不手拼字符串**：SKU 组合用子表行存（维度表 / 值表 / 组合明细表），不把 `"颜色:红;尺码:L"` 这类字符串当唯一 key 拼；保存/读取组合都查子表，组合子表要有唯一约束，写入放在事务里并逐对校验「值属于该维度、属于当前店铺」。
- **业务层不拼响应 JSON**：业务层只返回数组或 id，失败用 `throwExceptionMsg` 抛错；不在 `business/` 里 `echo`、`return json_encode(...)`、自己造 `{code,msg,data}` 外壳；响应外壳只在控制器 `Response::success / error` 出（脚本 B03 只覆盖控制器，业务层要人工看）。
- **限额/上限数字写死**：数量、金额、张数、条数等上限必须走配置或常量（如 `config('<模块>.manipulate.xxx')` 或类常量），不得在业务代码里写死魔数（如 `if ($count > 3)`、`$maxSize = 2097152`）；文案里拼接配置值可以，判断用的必须是配置或常量（脚本 B09 只查 `config('<模块>.manipulate.xxx')` 引用的键是否存在，不查数字写死）。
- **README 里写的目录清单是否齐全**：本次新增/改动的文件是否同步写进了对应目录的 `README.md`（`backend-webman/README.md` 第 1 节目录表、`frontend-uniapp/README.md` 目录结构、根 `README.md` 的四块目录说明）；新模块的 DDL、`docs/DB_SCHEMA-<模块>.md`、测试夹具是否都补了。
- **事务与并发**：跨表写、写历史、状态流转是否在事务内；有条件更新（如 `where('status', 旧值)`）防并发；测试是否覆盖重复操作会抛 `state_conflict`。
- **配置合并链**：webman 的 `config/<模块>/app.php` 是否保留；`config/<模块>/manipulate.php` 是否手动合并 `app/<模块>/config/manipulate.php`；ThinkPHP 版是否知道没有这套自动合并（限额直接改 `config/<模块>.php`）。
- **ThinkPHP 差异点**：改 `backend-thinkphp/` 对照样板时，是否仍用 `app/common.php` 的 `throwExceptionMsg`、`HttpResponseException`、路由完整类名 `@` 写法、`SessionInit` 中间件；差异点汇总见 `backend-thinkphp/README.md` 第 4 节（待用户确认项）。
- **测试与证据**：后端改动跑 `php tests/run.php` 全部 passed；本次模块目录跑检查脚本 0 FAIL；大项目只扫改动模块（`--changed` 或指定目录），不要全仓扫旧代码。
