-- Jalankan SEKALI pada database RLBX yang sudah ada.
ALTER TABLE `member`
  ADD COLUMN `roblox_user_id` BIGINT UNSIGNED NULL AFTER `hwid`,
  ADD COLUMN `roblox_username` VARCHAR(100) NULL AFTER `roblox_user_id`,
  ADD COLUMN `roblox_bound_at` DATETIME NULL AFTER `roblox_username`,
  ADD UNIQUE KEY `uq_member_roblox_user_id` (`roblox_user_id`);
