ALTER TABLE users ADD COLUMN failed_attempts INT NOT NULL DEFAULT 0 AFTER status;
ALTER TABLE users ADD COLUMN locked_until DATETIME DEFAULT NULL AFTER failed_attempts;
ALTER TABLE items ADD COLUMN returned_by INT DEFAULT NULL AFTER approved_by;
ALTER TABLE items ADD COLUMN returned_at DATETIME DEFAULT NULL AFTER returned_by;
ALTER TABLE items ADD FOREIGN KEY (returned_by) REFERENCES users(id) ON DELETE SET NULL;
INSERT IGNORE INTO settings (`key`,`value`) VALUES
('per_page','10'),
('login_max_attempts','5'),
('login_lockout_minutes','15');
