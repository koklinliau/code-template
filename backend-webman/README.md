# backend-webman 后端样板

> 一个能跑的最小 webman + think-orm 项目：公共层（`Response` / `Validate` / 校验基类 / 异常）、两个完整示范模块（公告 `notice`、工单 `ticket`）、SQLite 纯逻辑测试。照这里的文件结构抄，能避开控制器直传 `request()->post()`、状态码写死、限额写死、业务层拼 JSON 这几类常见坑。

跑测试（在 `backend-webman/` 下）：

```bash
php tests/run.php
# 27 passed, 0 failed
```

---

## 1. 目录结构与每个文件放什么、不放什么

只列样板自有、需要照抄的文件；webman 骨架自带的 `config/server.php`、`config/process.php`、`config/log.php` 等保持默认即可。

| 路径 | 放什么 | 不放什么 |
|------|--------|----------|
| `app/common/lib/Response.php` | 统一成功/失败响应外壳 `Response::success` / `Response::error` | 业务判断、查库 |
| `app/common/lib/Validate.php` | 调用验证器并抛错 `Validate::check` / `Validate::multiCheck` | 具体字段规则（规则写在模块 `validate` 类里） |
| `app/common/lib/Page.php` | 分页参数归一化 `Page::pageData` | 查询语句 |
| `app/common/validate/BaseValidate.php` | 所有模块验证器的基类，补充 `string`（只收字符串）与 `exists`（逗号分隔字段名，`isset` 判断字段都存在，不判空串）两条公共规则 | 某个模块专用的规则 |
| `app/common/business/BaseBusiness.php` | 业务层基类，声明 `protected object $model; protected int $id;` | 具体业务方法 |
| `app/exception/Http.php` | 业务异常渲染：把 `throwExceptionMsg` 序列化的 `{msg,status,data,other_status}` 解包成平铺 JSON | 业务错误文案、状态码定义 |
| `app/functions.php` | 全局函数：`translate` / `multiLang` / `safeJsonEncode` / `throwExceptionMsg` | 任何与具体模块耦合的逻辑 |
| `app/<模块>/route/<模块>.php` | `Route::group('/<模块>/api', ...)` 路由，只做路径到控制器方法的映射 | 参数校验、权限判断、业务分支 |
| `app/<模块>/controller/<模块>.php` | 取白名单字段 → `Validate::check` → 调 business → `Response::success`；构造函数从登录态取 `shop_id` / `operator_id` | SQL、状态流转、事务、`echo` / `exit` / `json_encode` |
| `app/<模块>/validate/<模块>Validate.php` | 继承 `BaseValidate`，写 `$rule` 与 `$scene`（每个接口一个场景） | 查库、算业务结果 |
| `app/<模块>/business/*.php` | 业务规则：查库、跨表、事务、状态机、写历史、读配置限额；返回数组或 id，失败用 `throwExceptionMsg` | 拼响应 JSON、读 `request()`、`echo`、`return json_encode` |
| `app/<模块>/config/manipulate.php` | 只放本模块要覆盖 `config/<模块>/manipulate.php` 默认值的键（样板里只有 `notice` 有这个文件） | 默认值（默认值写在 `config/<模块>/manipulate.php`） |
| `app/model/mysql/<域>/<名>.php` | think-orm 模型：`$table`、`getXxxAttr` / `setXxxAttr`、`getRemovedAttr`、`addHistory` | 业务流程、多表事务、响应结构 |
| `config/status.php` | 所有响应状态码（`success` / `error` / `state_conflict` 等），全项目只在这里定义一次 | 业务文案 |
| `config/system.php` | 枚举 int ↔ 可读词映射（`notice.status`、`ticket.status` / `type` / `action_type`） | 限额、状态码 |
| `config/<模块>/manipulate.php` | 模块默认限额与分页大小（如 `list.page_size`、`cover.max_count`） | 写死在代码里 |
| `config/route.php` | 关闭默认路由；`$app_list` 列出要加载路由的模块，逐个 require `app/<模块>/route/*.php` | 具体路由定义 |
| `config/think-orm.php` | 数据库连接：默认 sqlite（测试夹具），`DB_TYPE=mysql` 切 MySQL | 业务查询 |
| `config/notice/app.php`、`config/ticket/app.php` | webman 加载 `config/<模块>/*.php` 的开关：同目录 `app.php` 存在且 `enable => true` 时该模块配置才会被加载，**必须保留不可删**（删掉后 `config('notice.manipulate.*')` / `config('ticket.manipulate.*')` 全变 null） | 限额、枚举 |
| `docs/DB_SCHEMA-<模块>.md` | 表结构、索引、软删规则、状态码/类型码与 `config/system.php` 对照 | SQL 迁移语句 |
| [`docs/SKU与权限.md`](docs/SKU与权限.md) | 权限三张表 + 可选缓存 + 权限判断统一入口；SKU 维度/值/组合明细表 + 模型访问器 + 业务层组装；每节附静态检查规则与人工复审项 | 业务代码实现（文中仅为节选） |
| `sql_version/vN_xxx.sql` | 版本化 DDL（MySQL 8），`v1_init.sql` 是初始表 | 业务代码、数据修复脚本 |
| `tests/bootstrap.php`、`tests/run.php` | 纯逻辑测试脚手架：加载配置、初始化 think-orm、按 `tests/fixtures/schema.sqlite.sql` 重建 SQLite、定义 `test` / `assert_same` / `assert_throws_http` | 业务测试用例 |
| `tests/*_test.php` | 模块测试用例（`notice_test.php`、`ticket_test.php`、`ticket_factory_test.php`、`config_test.php`、`smoke_test.php`） | 连 MySQL 的集成测试 |
| `support/Request.php`、`support/Response.php` | 框架 Request 子类；Response 补了 `getBody()` 兼容访问器（Workerman v5 是 `rawBody()`） | 业务逻辑 |
| `public/uploads/<模块>/` | 模块上传文件落盘目录（`notice` 封面图） | 代码 |

---

## 2. 新增一个模块的照抄顺序

照下面的顺序建文件，每一步都能对照 `notice`（增删改查 + 上传）或 `ticket`（状态流转 + 历史 + 工厂）抄：

1. **DDL**：新建 `sql_version/vN_xxx.sql`（下一个版本号，不改已发布的旧版本文件）。表名用单数 snake_case，主键 `id`，时间列 `create_time` / `update_time` `DATETIME(4)`（UTC），软删只用 `remove_time`，不建外键，索引 `idx_` 开头。参考 `sql_version/v1_init.sql`。
2. **数据库说明**：新建 `docs/DB_SCHEMA-<模块>.md`，写清字段、索引、软删、状态码与 `config/system.php` 的映射。参考 `docs/DB_SCHEMA-公告与工单.md`。
3. **枚举与配置**：在 `config/system.php` 加本模块的 int ↔ 词映射；新建 `config/<模块>/app.php`（内容 `return ['enable' => true];`，这是 webman 加载 `config/<模块>/*.php` 的开关，没有它该目录下的配置全部不会被加载，见第 3 节）；在 `config/<模块>/manipulate.php` 加默认分页/上传限额。需要按部署覆盖默认值时，再建 `app/<模块>/config/manipulate.php`，并在 `config/<模块>/manipulate.php` 里手动合并（见第 3 节）。
4. **路由**：新建 `app/<模块>/route/<模块>.php`，用 `Route::group('/<模块>/api', ...)` 把每个接口映射到控制器方法：
   ```php
   Route::group('/notice/api', function () {
       $path = '\app\notice\controller\Notice@';

       Route::post('/notice/list', $path . 'list');
       Route::post('/notice/detail', $path . 'detail');
   })->middleware([]);
   ```
   再把模块名加进 `config/route.php` 的 `$app_list`（样板当前是 `['notice', 'ticket']`），否则路由文件不会被加载。
5. **控制器**：新建 `app/<模块>/controller/<模块>.php`。照 `app/notice/controller/Notice.php` 抄这几块：
   - 每个接口一个 `FIELDS_*` 白名单常量；
   - 构造函数从 `request()->session()` 取 `shop_id` / `operator_id`，`new <模块>Service($shopId, $operatorId)` 与 `new <模块>Validate()`；
   - 每个方法：`array_intersect_key($body, array_flip(self::FIELDS_xxx))` → `Validate::check($data, $this->validate, '场景名')` → 调 business → `Response::success(...)`。
6. **验证器**：新建 `app/<模块>/validate/<模块>Validate.php`，`extends BaseValidate`，写 `$rule`（每个字段一次）和 `$scene`（每个接口一个场景）。场景有差异时写 `sceneXxx(): void` 方法，参考 `app/ticket/validate/TicketValidate.php` 的 `sceneSubmit()`。
7. **业务类**：业务逻辑放 `app/<模块>/business/`。简单模块可直接用 `NoticeService extends BaseBusiness`；有状态流转/多类型时拆出工厂与状态机（照 `ticket` 抄：`TicketFactory`、`TicketTypeHandler`、`RepairTicket`、`ComplaintTicket`、`TicketStateMachine`、`TicketService`）。`TicketHistory` 不在 business 目录，它是模型（`app/model/mysql/Ticket/TicketHistory.php`，见步骤 8）。写不写 business 类的判断见第 4 节。
8. **模型**：新建 `app/model/mysql/<域>/<名>.php`，`protected $table` 写表名；有 `status` / `type` / `action_type` 列就写 `getXxxAttr` / `setXxxAttr`，有 JSON 列就写 get/set 访问器并覆盖 `__set`，有软删列就写 `getRemovedAttr`。参考 `app/model/mysql/Notice/Notice.php`、`app/model/mysql/Ticket/Ticket.php`、`app/model/mysql/Ticket/TicketHistory.php`。
9. **测试夹具与用例**：在 `tests/fixtures/schema.sqlite.sql` 加同列名的 SQLite 表；新建 `tests/<模块>_test.php`，照 `tests/notice_test.php` 写清表函数 + `test()` + `assert_same()` / `assert_throws_http()`。

> 顺序说明：第 1–2 步定表结构，第 3 步定枚举和限额，第 4–8 步从外到内（路由 → 控制器 → 验证器 → 业务 → 模型），最后补测试。

---

## 3. 配置三件套使用逻辑

三份配置各管一件事，不混用：

| 文件 | 管什么 | 代码里怎么读 / 用 |
|------|--------|------------------|
| `config/status.php` | 响应状态码 | `throwExceptionMsg('公告不存在', config('status.error'))`；`Response::error` 的 `$status` 参数 |
| `config/system.php` | 枚举 int ↔ 可读词 | 只在模型的 `getXxxAttr` / `setXxxAttr` 里 `config('system.notice.status')`、`config('system.ticket.type')` |
| `config/<模块>/manipulate.php` | 限额与分页默认值 | 业务层 `config('notice.manipulate.list.page_size', 20)`、`config('notice.manipulate.cover.max_count')` |

`config/status.php` 当前全部状态码：

```php
return [
    'success' => 1,
    'error' => 0,
    'not_login' => -1,
    'no_permission' => -2,
    'state_conflict' => -10,
    'system_error' => -99,
];
```

`config/system.php` 当前全部枚举（新增枚举按模块加同层键，不要改已有键）：

```php
return [
    'notice' => [
        'status' => [1 => 'online', 2 => 'offline'],
    ],
    'ticket' => [
        'status' => [1 => 'pending', 2 => 'processing', 3 => 'finished', 4 => 'cancelled'],
        'type' => [1 => 'repair', 2 => 'complaint'],
        'action_type' => [1 => 'submit', 2 => 'accept', 3 => 'finish', 4 => 'cancel'],
    ],
];
```

### `config/<模块>/app.php` 是模块配置的加载开关（必须保留，不可删）

webman 2.2.5 的 `Config::loadFromDir()` 只加载「同目录存在 `app.php` 且 `enable => true`」的子目录配置：`config/notice/manipulate.php` 能读成 `config('notice.manipulate.*')`、`config/ticket/manipulate.php` 能读成 `config('ticket.manipulate.*')`，前提正是同目录 `config/notice/app.php`、`config/ticket/app.php` 存在且 `return ['enable' => true];`。删掉 `app.php` 后 `config('notice.manipulate.*')` / `config('ticket.manipulate.*')` 全变 null（限额校验失效、分页默认值丢失），`tests/config_test.php` 会红。

### manipulate 为什么要在 `config/<模块>/manipulate.php` 里手动合并 `app/<模块>/config/manipulate.php`

webman 只会加载 `config/` 下的配置，**不会自动合并 `app/<模块>/config/`**。所以想让模块自己覆盖默认限额（比如某个部署把公告封面最大张数从 1 改成 3），必须在 `config/<模块>/manipulate.php` 末尾手动读取并合并：

```php
// config/notice/manipulate.php
$config = [
    'cover' => ['max_count' => 1, 'max_size' => 2 * 1024 * 1024, 'allow_ext' => ['jpg', 'jpeg', 'png', 'webp']],
    'list' => ['page_size' => 20],
];
// webman 不会自动合并 app/<模块>/config，这里手动合并本模块覆盖值
$override = dirname(__DIR__, 2) . '/app/notice/config/manipulate.php';
if (is_file($override)) {
    $config = array_replace_recursive($config, require $override);
}
return $config;
```

对应的覆盖文件 `app/notice/config/manipulate.php` 只写要改的键：

```php
return ['cover' => ['max_count' => 3]];
```

结果：`config('notice.manipulate.cover.max_count') === 3`，`max_size` / `allow_ext` / `list.page_size` 仍取默认值（`tests/config_test.php` 固定了这个合并结果）。`ticket` 没有覆盖文件，所以 `config/ticket/manipulate.php` 直接 `return ['list' => ['page_size' => 20]];`。

### 读配置的规则

- 业务层读限额一律 `config('<模块>.manipulate.xxx')`，并给默认值或确认键存在；**不要把数字写死在业务层**（写死属人工复审项；检查规则 B09 只查 `config('<模块>.manipulate.xxx')` 引用的键是否真的在配置里存在）。
- 抛异常的状态码一律 `config('status.xxx')`，**不要写死数字**（规则 B04）。
- 文案里的数字可以拼接配置值，例如 `'封面图最多 ' . $maxCount . ' 张'`，但判断用的必须是配置值。

---

## 4. 什么时候要写业务类

**要写 `business/<模块>Service.php` 的情况（满足任一条）**：

- 接口超过「查一张表直接返回」：要拼接/过滤/转换字段、要按 `shop_id` 隔离、要排除软删；
- 要跨表、写事务、做状态流转、写历史记录（参考 `TicketService::transfer()`：事务内查工单 → 状态机预判 → 条件更新防并发 → 写历史）；
- 同一段逻辑会在多个接口复用（如 `NoticeService::findOne()` 被详情/编辑/删除/上传共用）；
- 需要读写配置限额（如 `uploadCover` 读 `notice.manipulate.cover.*`）；
- 有多种类型且每种类型字段规则不同（用工厂 `TicketFactory` + 处理器接口 `TicketTypeHandler`）。

**不写业务类的情况**：纯查单表、没有规则、没有复用。可以在控制器里直接 `new Model()->where(...)->find()` 后返回，**不要为了目录对称硬包一层只做转发的 business 类**。

**业务类只写业务规则，不拼响应 JSON**：

- 方法返回数组或 id（`NoticeService::list()` 返回 `['list' => ..., 'total' => ...]`，`create()` 返回 `int $id`），由控制器包成 `Response::success(...)`；
- 失败抛 `throwExceptionMsg('公告不存在', config('status.error'))`，不自己返回 `['code' => ...]` 或 `Response`；
- 构造函数统一 `public function __construct(int $shopId, int $operatorId = 0)`，继承 `BaseBusiness`，不读 `request()`；
- 入参是控制器白名单过滤后的数组，业务层不直接信任原始请求。

---

## 5. 模型访问器、工厂、状态机：各抄哪几行

### 5.1 模型访问器（照 `app/model/mysql/Notice/Notice.php` 抄）

**`__set` 覆盖**（必须抄，原因写在源码注释里：think-orm v4 默认到 `save()` 才调用修改器，赋值后立即读取会拿到未转换的原值）：

```php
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
```

**int ↔ 词 映射**（`getXxxAttr` 把库里的 int 转成 `config/system.php` 里的词；`setXxxAttr` 收词或 int，非法值抛错）：

```php
public function getStatusAttr($value): string
{
    $map = config('system.notice.status');

    return $map[$value] ?? '';
}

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
```

`ticket` 的 `setStatusAttr` / `setTypeAttr` 共用一个 `private function mapEnumValue()`（`app/model/mysql/Ticket/Ticket.php`），getter 仍各自读 `config('system.ticket.status')` / `config('system.ticket.type')`；枚举键多于一个时照它抄。

**JSON 字段编解码**（`cover` 数组 ↔ JSON 字符串；`extra` 同理）：

```php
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
```

**软删标记**（模型 `$append = ['removed']`，输出结构里带 `removed: true/false`）：

```php
public function getRemovedAttr($value, $data): bool
{
    return isset($data['remove_time']) && $data['remove_time'] !== null;
}
```

**历史表**（`app/model/mysql/Ticket/TicketHistory.php`）：只追加不修改，写库统一走 `addHistory()`，同时照抄 `__set` 与 `getActionTypeAttr` / `setActionTypeAttr`。

### 5.2 工厂（照 `app/ticket/business/TicketFactory.php` 抄）

```php
interface TicketTypeHandler
{
    public function validate(array $data): void;

    public function normalize(array $data): array;
}

class TicketFactory
{
    public static function create(int $type): TicketTypeHandler
    {
        if ($type === 1) {
            return new RepairTicket();
        }

        if ($type === 2) {
            return new ComplaintTicket();
        }

        throwExceptionMsg('工单类型不合法', config('status.error'));
    }
}
```

子类只管本类型必填字段与归一化（`RepairTicket` 要求 `device_no`、把 `order_no` 置空；`ComplaintTicket` 相反）。未知类型抛 `config('status.error')` 业务异常，不能 500，也不能静默建错类型。

### 5.3 状态机（照 `app/ticket/business/TicketStateMachine.php` 抄）

```php
class TicketStateMachine
{
    public const PENDING = 1;
    public const PROCESSING = 2;
    public const FINISHED = 3;
    public const CANCELLED = 4;

    private const TRANSITIONS = [
        self::PENDING    => [self::PROCESSING, self::CANCELLED],
        self::PROCESSING => [self::FINISHED, self::CANCELLED],
        self::FINISHED   => [],
        self::CANCELLED  => [],
    ];

    public static function assertCanTransfer(int $from, int $to): void
    {
        if (!self::canTransfer($from, $to)) {
            throwExceptionMsg('当前工单状态不允许此操作', config('status.state_conflict'));
        }
    }

    public static function canTransfer(int $from, int $to): bool
    {
        return in_array($to, self::TRANSITIONS[$from] ?? [], true);
    }
}
```

状态流转不要散落在控制器里：在 business 层事务内先 `assertCanTransfer($current, $target)`，再带 `where('status', $current)` 做条件更新，受影响行数为 0 时抛 `config('status.state_conflict')`，最后写历史（照 `TicketService::transfer()` 抄）。

---

## 6. 公共库 `app/common/lib` 与 `app/functions.php`

| 类 / 函数 | 一句话用途 | 什么时候用 |
|-----------|-----------|-----------|
| `Response::success(string $message = 'OK', $data = [])` | 返回 `{"msg":..,"status":config('status.success'),"data":..}` | 控制器接口正常返回 |
| `Response::error(string $message = 'error', int $status = 0, $data = [], $otherStatus = [])` | 直接返回失败响应，可带 `data` 和附加顶层字段（如 `need_login`） | 需要不走异常、直接返回失败响应的场合（中间件/需要附加字段）；普通业务失败优先 `throwExceptionMsg` |
| `Validate::check($validateData, $validateClass, $sceneValue = null, $dataReturn = 0)` | 走验证器指定场景校验；失败时 `throwExceptionMsg($error)`（`$dataReturn=1` 时返回错误字符串不抛） | 控制器每个接口校验白名单数据 |
| `Validate::multiCheck($arrayOfValidation)` | 依次校验多组 `[数据, 验证器, 场景]`，第一组失败即抛业务异常 | 一次请求有多段表单/多组规则时 |
| `Page::pageData(int $page, int $pageSize): array` | 归一化分页参数：页码最小 1，每页 1~100 条，返回 `page` / `page_size` / `offset` | business 层列表查询算 `limit($offset, $page_size)` 前 |
| `BaseValidate`（`app/common/validate/BaseValidate.php`） | 验证器基类，内置 `string`（只收字符串）与 `exists`（规则写逗号分隔字段名，`isset` 判断这些字段都存在，不判空串） | 所有模块验证器 `extends BaseValidate` |
| `BaseBusiness`（`app/common/business/BaseBusiness.php`） | 业务层基类，声明 `protected object $model; protected int $id;` | 所有模块 business 类 `extends BaseBusiness` |
| `Http::render(Request $request): ?Response`（`app/exception/Http.php`） | 把 `throwExceptionMsg` 抛出的 JSON message 解包成 `{msg,status,data}` 平铺响应 | 框架自动调用，业务代码不直接调 |
| `translate(string $message): string` | 消息翻译入口；样板无多语言，原样返回 | 需要输出文案处（`Response` / `throwExceptionMsg` 内部已调用） |
| `multiLang(string $action, string $key): string` | 多语言文案 key 占位；样板返回 `"$action.$key"`（如 `validate.string`） | 校验规则返回文案时（`BaseValidate` 内部已用），业务代码一般不用 |
| `safeJsonEncode($data, int $flags = 0): string` | 容错 JSON 编码：非法 UTF-8 字节替换为 U+FFFD，编码失败也返回固定 JSON，绝不返回 false | 手动把数组编成 JSON 字符串、写日志或异常消息时；模型 JSON 字段访问器里仍用 `json_encode`（照第 5 节抄） |
| `throwExceptionMsg(string $msg, ?int $status = null, array $data = [], array $otherStatus = [], bool $replace = false): never` | 抛业务异常；`$status` 为 null 时默认 `config('status.error')`；`$data` 进响应的 `data`，`$otherStatus` 合并成顶层字段 | 所有业务失败、校验失败、权限/登录判断失败；第二个参数一律 `config('status.xxx')` |

---

## 7. 反面例子（错误 vs 正确）

### 7.1 控制器把 `request()->post()` 原样传给业务层（规则 B02）

错误——客户端多传的字段（`shop_id`、`remove_time`、`status`）全部进入业务层：

```php
public function create(Request $request)
{
    return Response::success('创建成功', ['id' => $this->bus->create($request->post())]);
}
```

正确——每个接口一个 `FIELDS_*` 白名单，先 `array_intersect_key` 再校验再进业务：

```php
private const FIELDS_CREATE = ['title', 'content', 'status', 'sort'];

public function create(Request $request)
{
    $body = (array)$request->post();
    $data = array_intersect_key($body, array_flip(self::FIELDS_CREATE));
    Validate::check($data, $this->validate, 'create');

    $id = $this->bus->create($data);

    return Response::success('创建成功', ['id' => $id]);
}
```

### 7.2 没有验证器类，在控制器里手写 if 判断（规则 B01 / B05）

错误——校验规则散落在控制器，换接口就复制一遍：

```php
public function create(Request $request)
{
    $title = trim((string)($request->post('title') ?? ''));
    if ($title === '') {
        throwExceptionMsg('标题不能为空');
    }
    // ...
}
```

正确——建 `NoticeValidate extends BaseValidate`，写 `$rule` + `$scene`，控制器只调 `Validate::check($data, $this->validate, 'create')`：

```php
class NoticeValidate extends BaseValidate
{
    protected $rule = [
        'title'   => 'require|requireTitle|string|max:100',
        'content' => 'require|string',
        'status'  => 'in:1,2',
        'sort'    => 'integer|egt:0',
    ];

    protected $scene = [
        'create' => ['title', 'content', 'status', 'sort'],
    ];

    protected function requireTitle($value, $rule = '', $data = [], $field = '', $title = '')
    {
        if (!is_string($value) || trim($value) === '') {
            return ':attribute 不能为空';
        }

        return true;
    }
}
```

### 7.3 自己造 `ApiResponse` 外壳（规则 B03）

错误——前端只认 `{msg, status, data}`，自造 `{code, message, result}` 外壳前端解析不了：

```php
return json(['code' => 0, 'message' => 'ok', 'result' => $data]);
```

正确——统一用 `app\common\lib\Response`，失败用 `throwExceptionMsg`：

```php
return Response::success('ok', $this->bus->list($data));
```

```php
throwExceptionMsg('公告不存在', config('status.error'));
```

### 7.4 状态码写死数字不用 `config('status.xxx')`（规则 B04）

错误：

```php
throwExceptionMsg('当前工单状态不允许此操作', -10);
throwExceptionMsg('没登录', -1);
```

正确：

```php
throwExceptionMsg('当前工单状态不允许此操作', config('status.state_conflict'));
throwExceptionMsg('没登录', config('status.not_login'));
```

### 7.5 限额数字写死在业务层（人工复审；B09 查不出数字写死，只查 `config('<模块>.manipulate.xxx')` 引用的键在配置里是否存在）

> 这一条没有对应的自动检查规则，靠复审按这条清单人工看：业务层出现的分页/上传/业务限额必须是 `config(...)`，不能是字面量。

错误——改配置不生效，换项目要改代码：

```php
$maxCount = 3;
$maxSize = 2 * 1024 * 1024;
$defaultPageSize = 20;
```

正确——默认值写在 `config/<模块>/manipulate.php`，覆盖值写在 `app/<模块>/config/manipulate.php`，业务层只读配置：

```php
$maxSize = (int)config('notice.manipulate.cover.max_size');
$maxCount = (int)config('notice.manipulate.cover.max_count');
$allowExt = (array)config('notice.manipulate.cover.allow_ext', []);
$defaultPageSize = (int)config('notice.manipulate.list.page_size', 20);
```

### 7.6 业务层 `echo` / `return json_encode`（检查规则 B03 只覆盖控制器；业务层不拼响应 JSON 属人工复审）

错误——webman 是常驻内存多进程，控制器返回 `Response`；业务层 `echo` 绕过了响应外壳，`json_encode` 字符串前端收到的是转义后的字符串：

```php
public function list(array $data)
{
    echo json_encode(['list' => []]);
    exit;
}
```

正确——业务层只返回数组 / id，控制器统一包 `Response::success`：

```php
// NoticeService
public function list(array $data): array
{
    // ...
    return ['list' => $list, 'total' => $total];
}
```

```php
// Notice 控制器
return Response::success('ok', $this->bus->list($data));
```

### 7.7 模型漏写访问器与 DDL 写错列名（规则 B06 / B08）

错误——接口直接输出 int 状态码，前端拿不到可读词；DDL 用 `created_at` / `is_deleted`：

```php
class Notice extends Model
{
    protected $table = 'notice';
}
```

```sql
CREATE TABLE `notices` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `status` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL,
  `is_deleted` TINYINT NOT NULL DEFAULT 0
);
```

正确——模型有 `getStatusAttr` / `setStatusAttr`（`type` / `action_type` 同理），表名单数、时间列 `create_time` / `update_time` `DATETIME(4)`、软删只用 `remove_time`：

```php
public function getStatusAttr($value): string
{
    $map = config('system.notice.status');

    return $map[$value] ?? '';
}

public function setStatusAttr($value): int
{
    // 见第 5.1 节完整实现
}
```

```sql
CREATE TABLE `notice` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `status` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `create_time` DATETIME(4) NOT NULL,
  `update_time` DATETIME(4) NOT NULL,
  `remove_time` DATETIME(4) DEFAULT NULL
);
```

---

## 8. 本地运行与测试

### 跑纯逻辑测试（默认 SQLite，不连 MySQL、不启服务）

```bash
cd backend-webman
php tests/run.php
```

- `tests/run.php` 逐个加载 `tests/*_test.php`；`tests/bootstrap.php` 每次运行先删 `runtime/template.sqlite`，再按 `tests/fixtures/schema.sqlite.sql` 重建夹具表。
- 当前 PHP 没启用 `pdo_sqlite` 时，`tests/run.php` 会自动探测并用 `php -d extension=pdo_sqlite` 重跑自身；探测不到则 fail fast 并提示在 `php.ini` 启用 `extension=pdo_sqlite`。
- 测试用例用三个辅助函数：`test(string $name, callable $fn)` 注册用例、`assert_same($expected, $actual, $msg = '')` 严格相等断言、`assert_throws_http(callable $fn, int $expectedStatus, string $msgContains = '')` 断言抛出 `app\exception\Http` 且解包后的 `status` / `msg` 符合预期。
- 全部通过打印 `N passed, 0 failed` 并退出 0；任一失败打印 `FAIL <用例名> <原因>` 并退出 1。

### 连 MySQL

1. 建库（库名 `code_template`，`utf8mb4`）：
   ```sql
   CREATE DATABASE `code_template` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
2. 导入 DDL：执行 `sql_version/v1_init.sql`。
3. 设环境变量切换连接（见 `config/think-orm.php` 的 `mysql` 连接）：
   ```bash
   DB_TYPE=mysql
   DB_HOST=127.0.0.1       # 默认 127.0.0.1
   DB_PORT=3306            # 默认 3306
   DB_USERNAME=root        # 默认 root
   DB_PASSWORD=
   ```
   不设 `DB_TYPE` 时默认走 `sqlite`（测试夹具库 `runtime/template.sqlite`）。
4. 注意：`tests/bootstrap.php` 目前固定重建 SQLite 夹具，连 MySQL 要手动验证接口或另写集成用例。

### 起 HTTP 服务（可选）

```bash
cd backend-webman
php start.php start        # Linux/macOS
php windows.php            # Windows（或双击 windows.bat）
```

接口路由都挂在 `/<模块>/api` 下，例如 `POST /notice/api/notice/list`、`POST /ticket/api/ticket/submit`。
