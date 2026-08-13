-- Jalankan SEKALI setelah v4 diunggah.
ALTER TABLE `member`
  ADD COLUMN `hwid_token` VARCHAR(64) DEFAULT NULL AFTER `hwid`,
  ADD COLUMN `hwid_bound_at` DATETIME DEFAULT NULL AFTER `hwid_token`,
  ADD UNIQUE KEY `uq_member_hwid_token` (`hwid_token`);

-- Token untuk member lama akan dibuat otomatis saat dashboard member dibuka.
