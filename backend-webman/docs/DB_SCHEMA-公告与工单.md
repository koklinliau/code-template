# 数据库说明：公告与工单

对应 DDL：`sql_version/v1_init.sql`（MySQL 8 / MariaDB）。测试夹具 `tests/fixtures/schema.sqlite.sql` 列名一致，类型换算：`TINYINT` / `INT UNSIGNED` → `INTEGER`、`DATETIME(4)` → `DATETIME`（存字符串）、`JSON` → `TEXT`，自增主键换成 `INTEGER PRIMARY KEY AUTOINCREMENT`；另外 SQLite 索引名是库级唯一，`ticket` 表的两个索引在 SQLite 夹具里改名为 `idx_ticket_shop_status`、`idx_ticket_shop_remove_time`（MySQL DDL 里的 `idx_shop_status`、`idx_shop_remove_time` 不变）。

通用约定（见设计文档 §3.6）：

- InnoDB、`utf8mb4` / `utf8mb4_unicode_ci`，表名单数 snake_case，不建外键。
- 主键 `id INT UNSIGNED AUTO_INCREMENT`。
- 时间列 `create_time` / `update_time` 为 `DATETIME(4) NOT NULL`（UTC），由 ORM 自动写入。
- 软删除只用 `remove_time`（`DATETIME(4) DEFAULT NULL`，NULL = 未删）。
- 状态 / 类型码存 int，文案映射统一放 `config/system.php`，模型用 `getXxxAttr` / `setXxxAttr` 转换。

## notice（公告）

| 字段 | 类型 | 说明 |
|------|------|------|
| `id` | INT UNSIGNED | 主键，自增 |
| `shop_id` | INT UNSIGNED | 店铺 id，默认 0 |
| `title` | VARCHAR(100) | 标题 |
| `content` | TEXT | 正文 |
| `cover` | JSON | 封面图 URL 数组（整块读写，模型访问器 `json_encode` / `json_decode`） |
| `status` | TINYINT UNSIGNED | 状态码，默认 1，映射见下 |
| `sort` | INT UNSIGNED | 排序值，默认 0 |
| `create_time` | DATETIME(4) | 创建时间（UTC） |
| `update_time` | DATETIME(4) | 更新时间（UTC） |
| `remove_time` | DATETIME(4) | 软删除时间，NULL = 未删 |

索引：

- `PRIMARY KEY (id)`
- `idx_shop_status (shop_id, status)`：按店铺列在线公告
- `idx_shop_remove_time (shop_id, remove_time)`：按店铺过滤软删

状态码（`config('system.notice.status')`）：

| 值 | 字符串 | 含义 |
|----|--------|------|
| 1 | `online` | 上线 |
| 2 | `offline` | 下线 |

## ticket（工单）

| 字段 | 类型 | 说明 |
|------|------|------|
| `id` | INT UNSIGNED | 主键，自增 |
| `shop_id` | INT UNSIGNED | 店铺 id，默认 0 |
| `type` | TINYINT UNSIGNED | 工单类型码，映射见下 |
| `status` | TINYINT UNSIGNED | 工单状态码，默认 1，映射见下 |
| `title` | VARCHAR(100) | 标题 |
| `content` | TEXT | 问题描述 |
| `device_no` | VARCHAR(64) | 设备编号，默认空串 |
| `order_no` | VARCHAR(64) | 关联订单号，默认空串 |
| `extra` | JSON | 扩展信息（原样 JSON 读写） |
| `create_time` | DATETIME(4) | 创建时间（UTC） |
| `update_time` | DATETIME(4) | 更新时间（UTC） |
| `remove_time` | DATETIME(4) | 软删除时间，NULL = 未删 |

索引：

- `PRIMARY KEY (id)`
- `idx_shop_status (shop_id, status)`：按店铺 + 状态筛选
- `idx_shop_type (shop_id, type)`：按店铺 + 类型筛选
- `idx_shop_remove_time (shop_id, remove_time)`：按店铺过滤软删
- `idx_device_no (device_no)`：按设备查工单
- `idx_order_no (order_no)`：按订单号查工单

状态码（`config('system.ticket.status')`）：

| 值 | 字符串 | 含义 |
|----|--------|------|
| 1 | `pending` | 待处理 |
| 2 | `processing` | 处理中 |
| 3 | `finished` | 已完成 |
| 4 | `cancelled` | 已取消 |

类型码（`config('system.ticket.type')`）：

| 值 | 字符串 | 含义 |
|----|--------|------|
| 1 | `repair` | 报修 |
| 2 | `complaint` | 投诉 |

## ticket_history（工单历史）

只追加、不修改，因此没有 `update_time` / `remove_time`。

| 字段 | 类型 | 说明 |
|------|------|------|
| `id` | INT UNSIGNED | 主键，自增 |
| `shop_id` | INT UNSIGNED | 店铺 id，默认 0 |
| `ticket_id` | INT UNSIGNED | 所属工单 id |
| `action_type` | TINYINT UNSIGNED | 动作码，映射见下 |
| `operator_id` | INT UNSIGNED | 操作人 id，默认 0 |
| `content` | VARCHAR(255) | 操作备注，默认空串 |
| `create_time` | DATETIME(4) | 创建时间（UTC） |

索引：

- `PRIMARY KEY (id)`
- `idx_ticket_id (ticket_id)`：查某工单的操作记录
- `idx_shop_create_time (shop_id, create_time)`：按店铺按时间范围查

动作码（`config('system.ticket.action_type')`）：

| 值 | 字符串 | 含义 |
|----|--------|------|
| 1 | `submit` | 提交 |
| 2 | `accept` | 受理 |
| 3 | `finish` | 完成 |
| 4 | `cancel` | 取消 |

## 上传限额（`config/notice/manipulate.php`）

`config/notice/manipulate.php` 提供公告上传的默认限额，模块可在 `app/notice/config/manipulate.php` 覆盖（webman 不会自动合并，配置文件里用手动 `array_replace_recursive` 合并）。

| 键 | 默认值 | 样板覆盖值 | 说明 |
|----|--------|-----------|------|
| `notice.manipulate.cover.max_count` | 1 | 3 | 单条公告最多上传封面数 |
| `notice.manipulate.cover.max_size` | 2097152（2 MB） | 同默认 | 单张图片最大字节数 |
| `notice.manipulate.cover.allow_ext` | `['jpg','jpeg','png','webp']` | 同默认 | 允许的图片扩展名 |
| `notice.manipulate.list.page_size` | 20 | 同默认 | 公告列表每页条数 |

工单列表每页条数见 `config/ticket/manipulate.php`：`ticket.manipulate.list.page_size = 20`。
