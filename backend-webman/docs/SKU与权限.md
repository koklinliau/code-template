# SKU 与权限专章

> 面向后端开发者：权限表怎么建、缓存怎么选、权限在哪里判；SKU 维度/值/组合表怎么建、模型访问器怎么写、业务层怎么组装。每节末尾列出对应检查规则：**静态检查规则 Bxx** 对应 `checks/check-backend.php`（脚本已落地，直接运行核对），**人工复审项** 对应 `checks/REVIEW_CHECKLIST.md` 的复审清单，静态脚本查不出。

---

## 1. 权限

### 1.1 权威数据：MariaDB 三张表

权限的权威数据只在 MariaDB，三张表固定叫 `role`、`permission`、`role_permission_relation`。**不要求一定放 Redis**：AJ 环境只有 file 和 MariaDB 可用，缓存层见 1.2，默认直接查 MariaDB。

权限码用字符串（如 `notice.create`），不是数字 id，也不是 `char(1)`。表名、时间列、软删、索引命名照 `sql_version/v1_init.sql` 的风格：

```sql
-- 角色：属于某个店铺（shop_id = 0 表示全局角色）
CREATE TABLE `role` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `shop_id` INT UNSIGNED NOT NULL DEFAULT 0,
  `name` VARCHAR(50) NOT NULL,
  `remark` VARCHAR(255) NOT NULL DEFAULT '',
  `create_time` DATETIME(4) NOT NULL,
  `update_time` DATETIME(4) NOT NULL,
  `remove_time` DATETIME(4) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_shop_remove_time` (`shop_id`, `remove_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 权限字典：菜单和按钮都在这张表，靠 parent_code 组树，靠 type 区分菜单/按钮
CREATE TABLE `permission` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `parent_code` VARCHAR(64) NOT NULL DEFAULT '',
  `code` VARCHAR(64) NOT NULL,
  `name` VARCHAR(50) NOT NULL,
  `type` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `sort` INT UNSIGNED NOT NULL DEFAULT 0,
  `create_time` DATETIME(4) NOT NULL,
  `update_time` DATETIME(4) NOT NULL,
  `remove_time` DATETIME(4) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_code` (`code`),
  KEY `idx_parent_code` (`parent_code`),
  KEY `idx_remove_time` (`remove_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 角色-权限关联：权限码是字符串，唯一约束 (role_id, permission_code)
CREATE TABLE `role_permission_relation` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `role_id` INT UNSIGNED NOT NULL,
  `permission_code` VARCHAR(64) NOT NULL,
  `create_time` DATETIME(4) NOT NULL,
  `update_time` DATETIME(4) NOT NULL,
  `remove_time` DATETIME(4) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_role_permission` (`role_id`, `permission_code`),
  KEY `idx_permission_code` (`permission_code`),
  KEY `idx_remove_time` (`remove_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

约定说明：

- `role` 有 `shop_id`；`permission` 是全局字典，不带 `shop_id`；`role_permission_relation` 通过 `role_id` 归属到店铺，不重复存 `shop_id`。
- `permission.code` 全局唯一，`parent_code` 指向父节点的 `code`，根节点 `parent_code = ''`。
- `permission.type` 的映射放进 `config/system.php`（和 `notice.status`、`ticket.type` 同一套写法）：

```php
// config/system.php 片段
'permission' => [
    'type' => [1 => 'menu', 2 => 'button'],
    // 只有选「文件缓存」或「Redis」时才用下面两个键；直接查 MariaDB 时忽略
    'cache' => [
        'key_prefix' => 'permission:role:',
        'expired' => 3600,
    ],
],
```

- `role_permission_relation.permission_code` 必须用 `VARCHAR(64)` 这类字符串列，不要用 `char(1)`，也不要改回数字 `permission_id`。

### 1.2 缓存层三选一（默认直接查 MariaDB）

| 方案 | 做法 | 失效 | 适用 |
|------|------|------|------|
| **A. MariaDB 直接查（默认推荐）** | 每次权限判断用 `role_permission_relation` + `role` 做一次带索引的查询 | 不需要缓存失效，改完角色权限立即生效 | 权限表很小、并发不高；AJ 环境首选，最简单 |
| B. 文件缓存 | 把某角色的权限码列表写到 `runtime/` 下文件，文件名用 `config('system.permission.cache.key_prefix') . $roleId`，超过 `config('system.permission.cache.expired')` 秒后视为过期 | 角色/关联表变更成功后删除该角色的缓存文件 | 只能文件存储、又不想每次查库 |
| C. Redis | 用 `key_prefix . $roleId` 作 key 存 JSON 数组或 hash，设置 `expired` 秒 TTL | 角色/关联表变更成功后删除对应 key | 已部署 Redis 且角色权限读多写少 |

默认写 A，不要为了「以后可能要缓存」先上 Redis。无论选 B 还是 C，key 前缀和过期时间都从 `config/system.php` 的 `permission.cache.key_prefix` / `permission.cache.expired` 读，不写死在业务代码里；切换方案时只改统一入口 `Permission` 类，调用方不变。

### 1.3 权限判断统一入口

所有权限判断走同一个入口，签名固定为 `checkPermission(int $roleId, string $code): bool`。放在 `app/common/lib/Permission.php`（和 `Response`、`Validate` 同一层），默认实现直接查 MariaDB：

```php
<?php

namespace app\common\lib;

use think\facade\Db;

class Permission
{
    /**
     * 权限判断统一入口。
     * $roleId：当前用户在当前店铺的角色 id；$code：权限码，如 notice.create。
     */
    public static function checkPermission(int $roleId, string $code): bool
    {
        if ($roleId <= 0 || $code === '') {
            return false;
        }

        $row = Db::name('role_permission_relation')
            ->alias('rpr')
            ->join('role r', 'r.id = rpr.role_id')
            ->where('rpr.role_id', $roleId)
            ->where('rpr.permission_code', $code)
            ->whereNull('rpr.remove_time')
            ->whereNull('r.remove_time')
            ->find();

        return !empty($row);
    }
}
```

调用示例（中间件或业务层统一做，不在每个控制器里各写一套）：

```php
use app\common\lib\Permission;

// 中间件里按路由声明的权限码统一检查；或业务方法入口检查
if (!Permission::checkPermission($roleId, 'notice.create')) {
    throwExceptionMsg('你不具备该权限', config('status.no_permission'));
}
```

**不要在控制器或业务层写死角色 id**，例如下面这种写法一律禁止：

```php
// 错误：角色 id 自增，不同环境、不同店铺对不上；超管权限应由数据决定
if ($roleId === 1) {
    return true;
}
```

超管也应是数据：给超管角色在 `role_permission_relation` 里授权限码（或给一个约定的 `all` 权限码，在统一入口里显式判断），而不是在代码里判断 `$roleId === 1`。

### 1.4 菜单与按钮权限按 `parent_code` 组装树

`permission` 表里菜单和按钮都按 `parent_code` 挂在父节点下。按当前角色过滤后组装：

```php
use think\facade\Db;

/**
 * 组装当前角色的菜单/按钮树；$roleId <= 0 返回空数组。
 */
public static function permissionTree(int $roleId): array
{
    if ($roleId <= 0) {
        return [];
    }

    $rows = Db::name('permission')
        ->whereNull('remove_time')
        ->order('sort', 'asc')
        ->order('id', 'asc')
        ->select()
        ->toArray();

    $byCode = array_column($rows, null, 'code');
    $allowed = Db::name('role_permission_relation')
        ->where('role_id', $roleId)
        ->whereNull('remove_time')
        ->column('permission_code');
    $allowedSet = array_fill_keys($allowed, true);

    // 勾选按钮时可能没勾父菜单，把祖先菜单一起补上，避免树里只有孤立的按钮
    foreach ($allowed as $code) {
        $cur = $byCode[$code] ?? null;
        while ($cur && $cur['parent_code'] !== '' && $cur['parent_code'] !== '0' && isset($byCode[$cur['parent_code']])) {
            $parent = $byCode[$cur['parent_code']];
            $allowedSet[$parent['code']] = true;
            $cur = $parent;
        }
    }

    $childrenMap = [];
    foreach ($rows as $row) {
        if (!isset($allowedSet[$row['code']])) {
            continue;
        }
        $parentKey = ($row['parent_code'] === '' || $row['parent_code'] === '0') ? '' : $row['parent_code'];
        $childrenMap[$parentKey][] = $row;
    }

    $build = function (string $parentKey) use (&$build, $childrenMap): array {
        $list = [];
        foreach ($childrenMap[$parentKey] ?? [] as $row) {
            $row['children'] = $build($row['code']);
            $list[] = $row;
        }
        return $list;
    };

    return $build('');
}
```

- 菜单节点和按钮节点通过 `type` 区分（1 = `menu`，2 = `button`）；前端控制按钮显隐时也可直接用 `role_permission_relation` 里该角色的权限码平铺列表。
- 组装树只用 `parent_code` 关联，不把父子关系拼成 `"1,2,3"` 字符串。
- 列表接口返回时如果走 `Permission` 模型，`type` 会由访问器转成 `menu` / `button` 词；直接用 `Db` 查则是 int，按需映射 `config('system.permission.type')`。

### 1.5 orderbook 真实路径对照（权限）

以下路径已在 `D:\phpEnv\webman\orderbook-backend-evolution` 实际核对存在：

| 路径 | 可参考什么 |
|------|-----------|
| `app/model/redis/MerchantPermission.php` | Redis 缓存权限列表的完整做法：每个店铺+员工的 key 拼接、过期时间读 `config('merchant.manipulate.permission.cache.expired')`、角色/授权变更后清理缓存；以及「零权限时缓存是空串，不能 `explode`，要原地返回 `[]`」这条生产踩过的坑。它强依赖 Redis，AJ 环境不要照抄存储，只参考缓存键与失效思路。 |
| `app/common/Authorization/Permission.php` | 角色-权限关联查询的 SQL 写法（`getPermissionForUser`、`hasPermissionForUser` 的 join）；注意它按 `merchant_*` 前缀动态建表、权限关联存数字 `permission_id` 且拆 `name` + `action`，新项目按本节的字符串权限码单表来，不要照抄这两点。 |
| `app/common/Authorization/Role.php` | 角色表操作、给用户绑角色、角色与权限关系维护的方法清单，可参考接口划分。 |
| `app/common/Authorization/Authorization.php` | 统一门面（组合 `Permission` 与 `Role`），可参考「对外只暴露一个门面」的封装方式。 |
| `app/common/Authorization/AuthorizationInterface.php` | 权限能力接口清单，适合作为新项目权限服务接口的对照。 |
| `app/common/Authorization/InitializeDb.php` | 该库自动建权限表的 DDL 位置；新项目 DDL 统一放 `sql_version/`，不要运行时 `CREATE TABLE`。 |
| `app/merchant/middleware/Auth.php` | 登录检查、店铺归属检查和权限拒绝的中间件写法；注意它按路由参数里的 `permissions` 校验，并在权限不足时 `throwExceptionMsg(..., config('status.permission deny'))`，可参考「权限拒绝必须抛状态码配置」的做法。 |
| `app/merchant/service/Permission.php` | 业务层封装权限判断：`permissionsNeed()` 设置所需权限、`checkValid()` 判权限、`all` 放行、零权限短路返回 false，可参考统一判断入口的调用形态。 |

### 1.6 检查规则（权限）

- **静态检查规则 B08**：扫描 `sql_version/*.sql`。`role` / `permission` / `role_permission_relation` 必须满足：表名单数 snake_case；非 `_history` 表必须有 `create_time`、`update_time` 且为 `DATETIME(4)`；不得出现 `is_deleted` / `deleted` / `active`；所有 `*_id`、`shop_id` 列必须出现在某个 `KEY` / `UNIQUE KEY` 中；索引名不得以 `_legacy` 结尾；权限码列不得是 `char(1)`（尤其不得再写 `permission_id char(1)`）。
- **静态检查规则 B06**：`permission` 表有 `type` 列，对应模型必须有 `getTypeAttr` 和 `setTypeAttr`（否则模型找得到却没转换器就 FAIL）。
- **静态检查规则 B04**：权限不足抛错时第二个参数必须是 `config('status.xxx')`（如 `config('status.no_permission')`），禁止写死 `-2` 或数字。
- **静态检查规则 B09**：`app/` 下业务代码不得出现 `CREATE TABLE`；所有建表语句放在 `sql_version/`。
- **人工复审项**：权限判断是否都走统一入口 `checkPermission(int $roleId, string $code): bool`；控制器/业务层是否写死 `if ($roleId === 1)` 或其它角色 id；权限码是否全链路用字符串；`role_permission_relation` 是否真有唯一约束 `(role_id, permission_code)`；角色授权及关联表变更是否在事务中完成并在提交后清理缓存（若启用文件/Redis 缓存）；菜单树是否按 `parent_code` 组装；零权限角色是否按空权限处理而不报错。

---

## 2. SKU

### 2.1 表结构：维度、值、组合明细

核心是三组表：

- `sku_key`：维度表（如「杯型」「温度」「甜度」）。
- `sku_value`：值表（属于某个维度，如「杯型」下的「大杯」「中杯」）。
- `product_sku` 组合父表 + `product_sku_detail` 组合明细子表：父表代表一个 SKU 组合，明细表一行记录该组合在某个维度上选中的一个值，列是 `parent_id` + `sku_key_id` + `sku_value_id`，唯一约束 `(shop_id, parent_id, sku_key_id)` 保证同一组合同一维度只能选一个值。

简化 DDL（可直接照抄，具体业务字段按模块增补）：

```sql
-- SKU 维度
CREATE TABLE `sku_key` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `shop_id` INT UNSIGNED NOT NULL DEFAULT 0,
  `name` VARCHAR(50) NOT NULL,
  `sort` INT UNSIGNED NOT NULL DEFAULT 0,
  `create_time` DATETIME(4) NOT NULL,
  `update_time` DATETIME(4) NOT NULL,
  `remove_time` DATETIME(4) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_shop_name` (`shop_id`, `name`),
  KEY `idx_shop_remove_time` (`shop_id`, `remove_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- SKU 值
CREATE TABLE `sku_value` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `shop_id` INT UNSIGNED NOT NULL DEFAULT 0,
  `sku_key_id` INT UNSIGNED NOT NULL,
  `value` VARCHAR(50) NOT NULL,
  `sort` INT UNSIGNED NOT NULL DEFAULT 0,
  `create_time` DATETIME(4) NOT NULL,
  `update_time` DATETIME(4) NOT NULL,
  `remove_time` DATETIME(4) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_shop_key` (`shop_id`, `sku_key_id`),
  KEY `idx_shop_remove_time` (`shop_id`, `remove_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- SKU 组合父表（一个商品可有多条组合）
CREATE TABLE `product_sku` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `shop_id` INT UNSIGNED NOT NULL DEFAULT 0,
  `product_id` INT UNSIGNED NOT NULL,
  `price` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '价格，单位分',
  `status` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `extra` JSON DEFAULT NULL,
  `create_time` DATETIME(4) NOT NULL,
  `update_time` DATETIME(4) NOT NULL,
  `remove_time` DATETIME(4) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_shop_product` (`shop_id`, `product_id`),
  KEY `idx_shop_status` (`shop_id`, `status`),
  KEY `idx_shop_remove_time` (`shop_id`, `remove_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- SKU 组合明细：一行一个维度取值；同一组合同一维度只能有一行
CREATE TABLE `product_sku_detail` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `shop_id` INT UNSIGNED NOT NULL DEFAULT 0,
  `parent_id` INT UNSIGNED NOT NULL,
  `sku_key_id` INT UNSIGNED NOT NULL,
  `sku_value_id` INT UNSIGNED NOT NULL,
  `create_time` DATETIME(4) NOT NULL,
  `update_time` DATETIME(4) NOT NULL,
  `remove_time` DATETIME(4) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_parent_key` (`shop_id`, `parent_id`, `sku_key_id`),
  KEY `idx_shop_parent` (`shop_id`, `parent_id`),
  KEY `idx_sku_key_id` (`sku_key_id`),
  KEY `idx_sku_value_id` (`sku_value_id`),
  KEY `idx_shop_remove_time` (`shop_id`, `remove_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

`product_sku.status` 在 `config/system.php` 加映射（模型访问器要用）：

```php
// config/system.php 片段
'product_sku' => [
    'status' => [1 => 'on_sale', 2 => 'off_sale'],
],
```

### 2.2 模型访问器节选

模型放 `app/model/mysql/Product/`。`ProductSku` 同时演示 int ↔ 词映射（`status`）和 JSON 编解码（`extra`），风格照 `app/model/mysql/Notice/Notice.php`、`app/model/mysql/Ticket/Ticket.php`：

```php
<?php

namespace app\model\mysql\Product;

use think\helper\Str;
use think\Model;

/**
 * SKU 组合父表模型：status 词/整数互转，extra JSON 读写。
 */
class ProductSku extends Model
{
    protected $table = 'product_sku';

    /**
     * 覆盖父类魔术赋值，让 status/extra 赋值立即走 setXxxAttr：
     * think-orm v4 默认到 save() 才调用修改器，赋值后立即读取会拿到未转换的原值。
     */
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

    /**
     * 状态：int → 可读词。
     */
    public function getStatusAttr($value): string
    {
        $map = config('system.product_sku.status', []);

        return $map[$value] ?? '';
    }

    /**
     * 状态：词或 int → int。
     */
    public function setStatusAttr($value): int
    {
        $map = config('system.product_sku.status', []);

        if (is_int($value) || (is_string($value) && ctype_digit($value))) {
            $code = (int)$value;
            if (isset($map[$code])) {
                return $code;
            }
            throwExceptionMsg('SKU 状态不合法', config('status.error'));
        }

        $words = array_flip($map);
        if (is_string($value) && isset($words[$value])) {
            return (int)$words[$value];
        }

        throwExceptionMsg('SKU 状态不合法', config('status.error'));
    }

    /**
     * extra：JSON → 数组；null/空 → []。
     */
    public function getExtraAttr($value): array
    {
        if ($value === null || $value === '') {
            return [];
        }

        if (is_array($value)) {
            return $value;
        }

        $decoded = json_decode((string)$value, true);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * extra：数组或 JSON 字符串 → JSON；null/空 → '[]'（兼容已编码字符串，二次调用幂等）。
     */
    public function setExtraAttr($value): string
    {
        if ($value === null || $value === '') {
            return '[]';
        }

        if (is_array($value)) {
            return json_encode($value, JSON_UNESCAPED_UNICODE);
        }

        if (is_string($value)) {
            $decoded = json_decode($value, true);
            if (is_array($decoded)) {
                return json_encode($decoded, JSON_UNESCAPED_UNICODE);
            }
            return json_encode($value, JSON_UNESCAPED_UNICODE);
        }

        return json_encode($value, JSON_UNESCAPED_UNICODE);
    }
}
```

- `app/model/mysql/Product/SkuKey.php`、`app/model/mysql/Product/SkuValue.php` 没有 `status` / `type` / `action_type` 列，按同样风格只写 `$table = 'sku_key'` / `'sku_value'` 即可，不需要额外访问器。
- 以后如果给 `sku_key` / `sku_value` 加 `status` 列，必须同步补 `getStatusAttr` / `setStatusAttr`。

### 2.3 业务层组装组合：子表查询 + 事务，不拼字符串

正解：组合存 `product_sku_detail` 一行一个维度，保存时**事务内**写父表 + 重写明细子表；读取时按 `parent_id` 查子表再按 `sku_key_id` 映射。不要像拼 URL 参数一样把组合拼成 `"1:3;2:5"` 字符串塞进一个字段，再用字符串函数拆。

下面是一份可照抄的保存片段（`app/product/business/ProductSkuService.php`，放在具体模块下，继承 `BaseBusiness` 的风格与样板一致）：

```php
<?php

namespace app\product\business;

use app\common\business\BaseBusiness;
use app\model\mysql\Product\ProductSku;
use think\facade\Db;

class ProductSkuService extends BaseBusiness
{
    private int $shopId;

    public function __construct(int $shopId)
    {
        $this->shopId = $shopId;
    }

    /**
     * 保存一个 SKU 组合：写父表 + 重写明细子表，整段放在事务里。
     * $selection 形如 [sku_key_id => sku_value_id, ...]，每个维度一个值。
     */
    public function saveCombination(int $productId, array $selection, array $data = []): int
    {
        if (empty($selection)) {
            throwExceptionMsg('请选择 SKU 组合', config('status.error'));
        }

        // 1. 校验：维度/值必须成对属于当前店铺且未软删，不信任前端传来的 key/value 组合
        $details = [];
        foreach ($selection as $keyId => $valueId) {
            $keyId = (int)$keyId;
            $valueId = (int)$valueId;

            $exists = Db::name('sku_value')
                ->where('shop_id', $this->shopId)
                ->where('id', $valueId)
                ->where('sku_key_id', $keyId)
                ->whereNull('remove_time')
                ->find();
            if (empty($exists)) {
                throwExceptionMsg('SKU 维度或值不存在', config('status.error'));
            }

            $details[] = ['sku_key_id' => $keyId, 'sku_value_id' => $valueId];
        }

        $now = date('Y-m-d H:i:s');

        return Db::transaction(function () use ($productId, $details, $data, $now) {
            // 2. 父表：这里演示新建组合；更新已有组合时先查出父表记录再更新
            $parent = new ProductSku();
            $parent->save([
                'shop_id'     => $this->shopId,
                'product_id'  => $productId,
                'price'       => (int)($data['price'] ?? 0),
                'status'      => $data['status'] ?? 1,
                'extra'       => $data['extra'] ?? null,
                'create_time' => $now,
                'update_time' => $now,
                'remove_time' => null,
            ]);
            $parentId = (int)$parent->getData('id');

            // 3. 明细子表：唯一键 (shop_id, parent_id, sku_key_id) 与软删会冲突，
            //    所以重写明细时在事务内物理删除旧行，再逐行插入新行
            Db::name('product_sku_detail')
                ->where('shop_id', $this->shopId)
                ->where('parent_id', $parentId)
                ->delete();

            $rows = [];
            foreach ($details as $detail) {
                $rows[] = [
                    'shop_id'      => $this->shopId,
                    'parent_id'    => $parentId,
                    'sku_key_id'   => $detail['sku_key_id'],
                    'sku_value_id' => $detail['sku_value_id'],
                    'create_time'  => $now,
                    'update_time'  => $now,
                    'remove_time'  => null,
                ];
            }
            Db::name('product_sku_detail')->insertAll($rows);

            return $parentId;
        });
    }

    /**
     * 读取某商品的所有组合：先查父表，再按 parent_id 批量查明细子表，按维度组装，不解析字符串。
     */
    public function listCombinations(int $productId): array
    {
        $parents = Db::name('product_sku')
            ->where('shop_id', $this->shopId)
            ->where('product_id', $productId)
            ->whereNull('remove_time')
            ->select()
            ->toArray();

        if (empty($parents)) {
            return [];
        }

        $parentIds = array_column($parents, 'id');
        $details = Db::name('product_sku_detail')
            ->where('shop_id', $this->shopId)
            ->whereIn('parent_id', $parentIds)
            ->whereNull('remove_time')
            ->select()
            ->toArray();

        $detailMap = [];
        foreach ($details as $detail) {
            $detailMap[$detail['parent_id']][$detail['sku_key_id']] = $detail['sku_value_id'];
        }

        foreach ($parents as &$parent) {
            $parent['sku'] = $detailMap[$parent['id']] ?? [];
        }
        unset($parent);

        return $parents;
    }
}
```

要点：

- 一个组合的每个维度在 `product_sku_detail` 里是一行；唯一约束 `uk_parent_key (shop_id, parent_id, sku_key_id)` 由数据库兜底防同一组合同维度重复，业务层还要先校验 `sku_value.sku_key_id` 与传入维度一致。
- 重写明细用物理删除旧行再插入，不用 `remove_time` 软删明细（软删会和唯一约束冲突）；父表 `product_sku` 仍按样板规范用 `remove_time` 软删。
- 读组合只查子表按 id 映射，不做 `GROUP_CONCAT` / `SUBSTRING_INDEX` / `FIND_IN_SET` 之类的字符串拆分。

### 2.4 orderbook 真实路径对照（SKU）

以下路径已在 `D:\phpEnv\webman\orderbook-backend-evolution` 实际核对存在：

| 路径 | 可参考什么 |
|------|-----------|
| `app/model/mysql/Ordering/SkuKey.php` | 维度表模型 `SkuKey`：按店铺查已存在的维度、按 `lang_id` 分语言 union 的写法可了解旧设计；其中有 `max(id)` 取当前 id 的旧写法，新项目不要照抄（规则 B10 禁止用 `max('id') + 1` 取新 id）。 |
| `app/model/mysql/Ordering/SkuValue.php` | 值表模型 `SkuValue`：通过 `key_id` 关联维度、按 `key_id` + `value` 查询；同样带多语言 union 和 `max(id)`，新项目只需要单语言 + 单 `id` 主键，且不要用 `max(id)`。 |
| `app/model/mysql/Ordering/KindDetail.php` | **反例**：把组合拼成 `keyId:valueId;...` 字符串存进 `ordering_kind_detail.name`，再用 `GROUP_CONCAT`、`SUBSTRING_INDEX`、`FIND_IN_SET` 拆字符串还原名称；新项目不要照抄，按本节组合明细子表来。 |
| `sql_version/v1.sql` | orderbook 的 `sku_key`、`sku_value` 真实建表语句：多语言列 `lang_id`、联合主键 `(shop_id, id, lang_id)`、`create_time DATETIME DEFAULT CURRENT_DATE`、无组合明细表；可对照它是怎么存维度和值的，但新样板按 `v1_init.sql` 风格用单 `id` 自增主键和 `DATETIME(4)` 时间列。 |

样板内可对照的路径：`sql_version/v1_init.sql`（DDL 命名与时间列风格）、`app/model/mysql/Notice/Notice.php` 与 `app/model/mysql/Ticket/Ticket.php`（模型访问器风格）、`app/ticket/business/TicketService.php`（`Db::transaction` 事务写法）。

### 2.5 检查规则（SKU）

- **静态检查规则 B08**：扫描 `sql_version/*.sql`。`sku_key` / `sku_value` / `product_sku` / `product_sku_detail` 必须满足：表名单数 snake_case；非 `_history` 表必须有 `create_time`、`update_time` 且为 `DATETIME(4)`；不得出现 `is_deleted` / `deleted` / `active`；金额列（列名含 `price` / `amount` / `fee` / `money`）不得是 `DECIMAL` 或 `VARCHAR`，本节 `product_sku.price` 用 `INT UNSIGNED` 存分；所有 `*_id`、`shop_id` 列必须出现在某个 `KEY` / `UNIQUE KEY` 中；索引名不得以 `_legacy` 结尾。
- **静态检查规则 B06**：`product_sku` 表有 `status` 列，`ProductSku` 模型必须同时有 `getStatusAttr` 和 `setStatusAttr`。
- **静态检查规则 B10**：`app/` 下不得出现用 `max('id')` / `MAX(id)` 取新 id 的写法（如 `->max('id') + 1`），新 id 一律走自增主键或数据库生成，不照抄 orderbook 旧模型里的 `max(id)`。
- **静态检查规则 B04**：业务校验失败抛错时第二个参数必须是 `config('status.xxx')`，不写死状态码数字。
- **静态检查规则 B09**：`app/` 下不得出现 `CREATE TABLE`，建表只放 `sql_version/`。
- **人工复审项**：SKU 组合子表是否真的存在唯一约束 `(shop_id, parent_id, sku_key_id)`（计划里的静态规则 B08 只检查通用 DDL 约束，不专门校验这条唯一键）；业务层保存组合是否在事务内写父表 + 明细子表；是否逐对校验 `sku_value` 属于对应 `sku_key_id` 且属于当前店铺；是否用子表行存组合而不是拼字符串当 key（对照反面样例 `KindDetail.php`）；读取组合是否按 `parent_id` 查子表而不是解析字符串；重写明细是否避免软删与唯一键冲突。

---

## 3. 快速对照：静态规则 vs 人工复审

| 主题 | 静态检查规则 | 人工复审项 |
|------|--------------|------------|
| 权限 DDL | B08（表名/时间列/软删/索引/权限码非 `char(1)`）、B09（不在 app 里建表） | 确认唯一约束 `(role_id, permission_code)` 真的存在 |
| 权限模型 | B06（`permission` 有 `type` 列须有 `getTypeAttr` / `setTypeAttr`） | — |
| 权限判断 | B04（拒绝抛错用 `config('status.xxx')`） | 统一入口 `checkPermission(int $roleId, string $code): bool`；不写死 `$roleId === 1`；菜单按 `parent_code` 组树；缓存失效 |
| SKU DDL | B08（表名/时间列/金额列类型/索引）、B09 | 子表唯一约束 `(shop_id, parent_id, sku_key_id)` |
| SKU 模型 | B06（`product_sku.status` 须有 `getStatusAttr` / `setStatusAttr`） | — |
| SKU 业务 | B04、B10（不用 `max('id')` 取新 id） | 事务内写父表+子表；不拼字符串当 key；逐对校验维度与值归属；读取按子表查询 |
