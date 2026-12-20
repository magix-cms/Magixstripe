CREATE TABLE IF NOT EXISTS `mc_stripe_config` (
    `id_stripe` SMALLINT(3) UNSIGNED NOT NULL AUTO_INCREMENT,
    `mode` ENUM('test', 'live') NOT NULL DEFAULT 'test',
    `test_admin_only` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
    `public_key` VARCHAR(150) NOT NULL DEFAULT '',
    `secret_key` VARCHAR(150) NOT NULL DEFAULT '',
    `webhook_secret` VARCHAR(150) NOT NULL DEFAULT '',
    `test_public_key` VARCHAR(150) NOT NULL DEFAULT '',
    `test_secret_key` VARCHAR(150) NOT NULL DEFAULT '',
    `test_webhook_secret` VARCHAR(150) NOT NULL DEFAULT '',
    PRIMARY KEY (`id_stripe`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `mc_stripe_history` (
    `id_stripe_h` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `session_key_cart` VARCHAR(64) NULL,
    `order_ref` VARCHAR(64) NOT NULL,
    `stripe_session_id` VARCHAR(150) NOT NULL,
    `payment_intent` VARCHAR(150) NULL,
    `customer_email` VARCHAR(150) NULL,
    `amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `mode` ENUM('test', 'live') NOT NULL DEFAULT 'live',
    `status` ENUM('pending', 'paid', 'canceled', 'failed') NOT NULL DEFAULT 'pending',
    `date_register` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_stripe_h`),
    KEY `idx_order` (`order_ref`),
    UNIQUE KEY `uniq_stripe_sess` (`stripe_session_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
