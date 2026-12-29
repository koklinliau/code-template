-- 公告：封面存 JSON 数组（整块读写，用模型访问器编解码），状态码见 config/system.php notice.status
CREATE TABLE `notice` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `shop_id` INT UNSIGNED NOT NULL DEFAULT 0,
  `title` VARCHAR(100) NOT NULL,
  `content` TEXT NOT NULL,
  `cover` JSON DEFAULT NULL,
  `status` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `sort` INT UNSIGNED NOT NULL DEFAULT 0,
  `create_time` DATETIME(4) NOT NULL,
  `update_time` DATETIME(4) NOT NULL,
  `remove_time` DATETIME(4) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_shop_status` (`shop_id`, `status`),
  KEY `idx_shop_remove_time` (`shop_id`, `remove_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `ticket` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `shop_id` INT UNSIGNED NOT NULL DEFAULT 0,
  `type` TINYINT UNSIGNED NOT NULL,
  `status` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `title` VARCHAR(100) NOT NULL,
  `content` TEXT NOT NULL,
  `device_no` VARCHAR(64) NOT NULL DEFAULT '',
  `order_no` VARCHAR(64) NOT NULL DEFAULT '',
  `extra` JSON DEFAULT NULL,
  `create_time` DATETIME(4) NOT NULL,
  `update_time` DATETIME(4) NOT NULL,
  `remove_time` DATETIME(4) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_shop_status` (`shop_id`, `status`),
  KEY `idx_shop_type` (`shop_id`, `type`),
  KEY `idx_shop_remove_time` (`shop_id`, `remove_time`),
  KEY `idx_device_no` (`device_no`),
  KEY `idx_order_no` (`order_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 历史表只追加不修改，所以只有 create_time
CREATE TABLE `ticket_history` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `shop_id` INT UNSIGNED NOT NULL DEFAULT 0,
  `ticket_id` INT UNSIGNED NOT NULL,
  `action_type` TINYINT UNSIGNED NOT NULL,
  `operator_id` INT UNSIGNED NOT NULL DEFAULT 0,
  `content` VARCHAR(255) NOT NULL DEFAULT '',
  `create_time` DATETIME(4) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_ticket_id` (`ticket_id`),
  KEY `idx_operator_id` (`operator_id`),
  KEY `idx_shop_create_time` (`shop_id`, `create_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
