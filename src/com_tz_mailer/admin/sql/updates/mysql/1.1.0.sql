-- Drag & drop email builder: which editor a template uses and the builder's own source.
ALTER TABLE `#__tz_mailer_templates` ADD COLUMN `editor` varchar(20) NOT NULL DEFAULT 'html' AFTER `body`;
ALTER TABLE `#__tz_mailer_templates` ADD COLUMN `design` mediumtext NULL AFTER `editor`;
