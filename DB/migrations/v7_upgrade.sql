-- In Out Management System - Consolidated Hardening & Performance Migration (v7)
-- Backup your database BEFORE running this migration.

-- 1. Align column widths with updatedb.txt (prevent truncation)
ALTER TABLE `inout`
  MODIFY `cardnumber` VARCHAR(30) NOT NULL,
  MODIFY `loc` VARCHAR(100) NOT NULL DEFAULT '';

ALTER TABLE `loc`
  MODIFY `loc` VARCHAR(100) NOT NULL;

-- 2. Normalize charset to utf8mb4
ALTER TABLE `inout` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `loc`   CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `log`   CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `news`  CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `roles` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `setup` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `tmp2`  CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `users` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- 3. Convert primary keys to AUTO_INCREMENT (eliminates getsl() race condition)
ALTER TABLE `inout` MODIFY `sl` INT NOT NULL AUTO_INCREMENT;
ALTER TABLE `log`   MODIFY `id` INT NOT NULL AUTO_INCREMENT;
ALTER TABLE `news`  MODIFY `id` INT NOT NULL AUTO_INCREMENT;
ALTER TABLE `roles` MODIFY `id` INT NOT NULL AUTO_INCREMENT;
ALTER TABLE `users` MODIFY `id` INT NOT NULL AUTO_INCREMENT;

-- 4. Add missing constraints & performance indexes
ALTER TABLE `loc`   ADD UNIQUE KEY `uq_loc_name` (`loc`);
ALTER TABLE `setup` MODIFY `var` VARCHAR(100) NOT NULL;
ALTER TABLE `setup` ADD PRIMARY KEY (`var`);

ALTER TABLE `inout`
  ADD INDEX `idx_inout_date_loc_status` (`date`, `loc`, `status`),
  ADD INDEX `idx_inout_card_date_status` (`cardnumber`, `date`, `status`),
  ADD INDEX `idx_inout_date_gender_loc` (`date`, `gender`, `loc`),
  ADD INDEX `idx_inout_loc_sl` (`loc`, `sl`);

-- 5. Clean up duplicate R01 access code in Master role
UPDATE `roles`
SET `acc_code` = 'INDEX;S01;A02;R01;N01;U02;U03;'
WHERE `id` = 1;

-- 6. Remove obsolete scratch table
DROP TABLE IF EXISTS `tmp3`;
