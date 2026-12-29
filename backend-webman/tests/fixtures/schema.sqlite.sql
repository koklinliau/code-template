-- SQLite 测试夹具：与 sql_version/v1_init.sql 列名一致；JSON 用 TEXT，时间用 DATETIME 存字符串
-- 由 tests/bootstrap.php 每次运行测试时删除 runtime/template.sqlite 后重建
CREATE TABLE `notice` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `shop_id` INTEGER NOT NULL DEFAULT 0,
  `title` VARCHAR(100) NOT NULL,
  `content` TEXT NOT NULL,
  `cover` TEXT DEFAULT NULL,
  `status` INTEGER NOT NULL DEFAULT 1,
  `sort` INTEGER NOT NULL DEFAULT 0,
  `create_time` DATETIME NOT NULL,
  `update_time` DATETIME NOT NULL,
  `remove_time` DATETIME DEFAULT NULL
);
CREATE INDEX `idx_shop_status` ON `notice` (`shop_id`, `status`);
CREATE INDEX `idx_shop_remove_time` ON `notice` (`shop_id`, `remove_time`);

CREATE TABLE `ticket` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `shop_id` INTEGER NOT NULL DEFAULT 0,
  `type` INTEGER NOT NULL,
  `status` INTEGER NOT NULL DEFAULT 1,
  `title` VARCHAR(100) NOT NULL,
  `content` TEXT NOT NULL,
  `device_no` VARCHAR(64) NOT NULL DEFAULT '',
  `order_no` VARCHAR(64) NOT NULL DEFAULT '',
  `extra` TEXT DEFAULT NULL,
  `create_time` DATETIME NOT NULL,
  `update_time` DATETIME NOT NULL,
  `remove_time` DATETIME DEFAULT NULL
);
CREATE INDEX `idx_ticket_shop_status` ON `ticket` (`shop_id`, `status`);
CREATE INDEX `idx_shop_type` ON `ticket` (`shop_id`, `type`);
CREATE INDEX `idx_ticket_shop_remove_time` ON `ticket` (`shop_id`, `remove_time`);
CREATE INDEX `idx_device_no` ON `ticket` (`device_no`);
CREATE INDEX `idx_order_no` ON `ticket` (`order_no`);

CREATE TABLE `ticket_history` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `shop_id` INTEGER NOT NULL DEFAULT 0,
  `ticket_id` INTEGER NOT NULL,
  `action_type` INTEGER NOT NULL,
  `operator_id` INTEGER NOT NULL DEFAULT 0,
  `content` VARCHAR(255) NOT NULL DEFAULT '',
  `create_time` DATETIME NOT NULL
);
CREATE INDEX `idx_ticket_id` ON `ticket_history` (`ticket_id`);
CREATE INDEX `idx_operator_id` ON `ticket_history` (`operator_id`);
CREATE INDEX `idx_shop_create_time` ON `ticket_history` (`shop_id`, `create_time`);
