INSERT IGNORE INTO settings (`key`,`value`) VALUES
('smtp_enabled','0'),
('smtp_host','smtp.gmail.com'),
('smtp_port','587'),
('smtp_user',''),
('smtp_pass',''),
('smtp_from','osas@bestlink.edu.ph'),
('smtp_from_name','Bestlink OSAS - Lost & Found');
CREATE TABLE IF NOT EXISTS audit_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL,
  action VARCHAR(80) NOT NULL,
  details VARCHAR(255) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS dismissed_matches (
  id INT AUTO_INCREMENT PRIMARY KEY,
  lost_id INT NOT NULL,
  found_id INT NOT NULL,
  user_id INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY ux_dismiss (lost_id, found_id)
) ENGINE=InnoDB;
SET @has_cc := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='claims' AND COLUMN_NAME='claim_code');
SET @alter_sql := IF(@has_cc=0,'ALTER TABLE claims ADD COLUMN claim_code VARCHAR(20) NULL UNIQUE AFTER id','SELECT 1');
PREPARE stmt FROM @alter_sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
INSERT IGNORE INTO item_statuses (`key`,label,color,sort_order) VALUES ('archived','Archived','gray',6);
INSERT IGNORE INTO settings (`key`,`value`) VALUES ('archive_days','30');
ALTER TABLE settings MODIFY COLUMN `value` TEXT NOT NULL;
