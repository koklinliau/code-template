-- 反面样例：违反 B08 数据库规范的所有 DDL 样例

-- B08：表名复数（s 结尾）
-- B08：created_at 禁用、缺 create_time/update_time
-- B08：is_deleted / active 禁用
-- B08：金额列 price 用 DECIMAL、amount 用 VARCHAR
-- B08：shop_id / order_no 未进任何索引
CREATE TABLE `notices` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `status` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL,
  `is_deleted` TINYINT NOT NULL DEFAULT 0,
  `active` TINYINT NOT NULL DEFAULT 1,
  `price` DECIMAL(10,2) NOT NULL DEFAULT 0,
  `amount` VARCHAR(20) NOT NULL DEFAULT '',
  `shop_id` INT UNSIGNED NOT NULL DEFAULT 0,
  `order_no` VARCHAR(64) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- B08：表名 camelCase，且缺时间列
CREATE TABLE `badCamelCase` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(50) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- B08：时间列用 VARCHAR / INT
CREATE TABLE `bad_time_type` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `create_time` VARCHAR(20) NOT NULL,
  `update_time` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- B08：时间列缺 DATETIME(4) 精度
CREATE TABLE `bad_precision` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `create_time` DATETIME NOT NULL,
  `update_time` DATETIME(3) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- B08：_history 表缺 create_time DATETIME(4)，且出现 updated_at
CREATE TABLE `bad_log_history` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `updated_at` DATETIME(4) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- B08：permission_id 用 char(1)
CREATE TABLE `bad_permission` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `permission_id` CHAR(1) NOT NULL DEFAULT '',
  `create_time` DATETIME(4) NOT NULL,
  `update_time` DATETIME(4) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_permission_id` (`permission_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- B08：*_id / *_no / row_key 未进索引，索引名以 _legacy 结尾
CREATE TABLE `bad_index` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `shop_id` INT UNSIGNED NOT NULL DEFAULT 0,
  `parent_id` INT UNSIGNED NOT NULL DEFAULT 0,
  `order_no` VARCHAR(64) NOT NULL DEFAULT '',
  `row_key` VARCHAR(64) NOT NULL DEFAULT '',
  `create_time` DATETIME(4) NOT NULL,
  `update_time` DATETIME(4) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_create_time_legacy` (`create_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- B08：同表同时有 *_raw、*_kind 列，且有同前缀子表 bad_record_detail
-- B06：bad_record 有 status / type 列（对应 BadModel 缺访问器）
CREATE TABLE `bad_record` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `shop_id` INT UNSIGNED NOT NULL DEFAULT 0,
  `status` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `type` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `extra_raw` TEXT,
  `extra_kind` TINYINT NOT NULL DEFAULT 0,
  `create_time` DATETIME(4) NOT NULL,
  `update_time` DATETIME(4) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_shop_status` (`shop_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `bad_record_detail` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `bad_record_id` INT UNSIGNED NOT NULL,
  `create_time` DATETIME(4) NOT NULL,
  `update_time` DATETIME(4) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_bad_record_id` (`bad_record_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- B08：同表同时有 value_text / value_int / value_float / value_bool / value_json
CREATE TABLE `bad_value` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `value_text` VARCHAR(255) DEFAULT NULL,
  `value_int` INT DEFAULT NULL,
  `value_float` DOUBLE DEFAULT NULL,
  `value_bool` TINYINT DEFAULT NULL,
  `value_json` JSON DEFAULT NULL,
  `create_time` DATETIME(4) NOT NULL,
  `update_time` DATETIME(4) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- B06：bad_history 有 action_type 列（对应 BadHistory 缺访问器）
CREATE TABLE `bad_history` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `shop_id` INT UNSIGNED NOT NULL DEFAULT 0,
  `action_type` TINYINT UNSIGNED NOT NULL,
  `create_time` DATETIME(4) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_shop_create_time` (`shop_id`, `create_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- B06：filename_model 有 status 列（对应 FilenameModel 按文件名匹配、缺访问器）
CREATE TABLE `filename_model` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `status` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `create_time` DATETIME(4) NOT NULL,
  `update_time` DATETIME(4) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
