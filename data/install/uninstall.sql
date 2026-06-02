SET foreign_key_checks = 0;
DROP TABLE IF EXISTS `gds_path_id`;
DELETE FROM `setting` WHERE `id` LIKE 'google_drive_storage_%';
SET foreign_key_checks = 1;
