ALTER TABLE `mc_stripe_config`
    ADD COLUMN `mode` ENUM('test', 'live') NOT NULL DEFAULT 'test' AFTER `id_stripe`,
    ADD COLUMN `test_admin_only` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1 AFTER `mode`,
    ADD COLUMN `test_public_key` VARCHAR(150) NOT NULL DEFAULT '' AFTER `webhook_secret`,
    ADD COLUMN `test_secret_key` VARCHAR(150) NOT NULL DEFAULT '' AFTER `test_public_key`,
    ADD COLUMN `test_webhook_secret` VARCHAR(150) NOT NULL DEFAULT '' AFTER `test_secret_key`;

ALTER TABLE `mc_stripe_history`
    ADD COLUMN `payment_intent` VARCHAR(150) NULL AFTER `stripe_session_id`,
    ADD COLUMN `customer_email` VARCHAR(150) NULL AFTER `payment_intent`,
    ADD COLUMN `mode` ENUM('test', 'live') NOT NULL DEFAULT 'live' AFTER `amount`;
