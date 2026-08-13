-- Jalankan hanya jika kolom berikut BELUM ada.
-- Jika sudah ada, jangan jalankan ulang.

ALTER TABLE `member`
  ADD COLUMN `roblox_user_id` VARCHAR(32) DEFAULT NULL,
  ADD COLUMN `roblox_username` VARCHAR(100) DEFAULT NULL,
  ADD COLUMN `roblox_bound_at` DATETIME DEFAULT NULL;

-- Opsional untuk instalasi baru:
-- ALTER TABLE `member` ADD UNIQUE KEY `uq_member_roblox_user_id` (`roblox_user_id`);
