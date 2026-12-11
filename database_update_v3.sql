USE bestlink_lost_found;
CREATE TABLE IF NOT EXISTS roles (
  `key` VARCHAR(20) PRIMARY KEY,
  label VARCHAR(50) NOT NULL,
  is_active TINYINT(1) DEFAULT 1
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS user_statuses (
  `key` VARCHAR(20) PRIMARY KEY,
  label VARCHAR(50) NOT NULL,
  color VARCHAR(20) DEFAULT 'gray'
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS item_statuses (
  `key` VARCHAR(20) PRIMARY KEY,
  label VARCHAR(50) NOT NULL,
  color VARCHAR(20) DEFAULT 'gray',
  sort_order INT DEFAULT 0
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS claim_statuses (
  `key` VARCHAR(20) PRIMARY KEY,
  label VARCHAR(50) NOT NULL,
  color VARCHAR(20) DEFAULT 'gray'
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS report_types (
  `key` VARCHAR(20) PRIMARY KEY,
  label VARCHAR(50) NOT NULL
) ENGINE=InnoDB;
INSERT IGNORE INTO roles (`key`,label) VALUES
('student','Student'),('osas','OSAS Staff'),('admin','Admin');
INSERT IGNORE INTO user_statuses (`key`,label,color) VALUES
('pending','Pending Approval','yellow'),
('approved','Approved','green'),
('rejected','Rejected','red');
INSERT IGNORE INTO item_statuses (`key`,label,color,sort_order) VALUES
('pending','Pending Approval','yellow',1),
('listed','Listed','blue',2),
('claimed','Claimed','orange',3),
('returned','Returned','green',4),
('rejected','Rejected','red',5);
INSERT IGNORE INTO claim_statuses (`key`,label,color) VALUES
('pending','Pending Verification','yellow'),
('need_proof','Need More Proof','orange'),
('approved','Approved','green'),
('rejected','Rejected','red');
INSERT IGNORE INTO report_types (`key`,label) VALUES
('lost','Lost'),('found','Found');
ALTER TABLE users MODIFY COLUMN role VARCHAR(20) NOT NULL DEFAULT 'student';
ALTER TABLE users MODIFY COLUMN status VARCHAR(20) NOT NULL DEFAULT 'pending';
ALTER TABLE items MODIFY COLUMN report_type VARCHAR(20) NOT NULL;
ALTER TABLE items MODIFY COLUMN status VARCHAR(20) NOT NULL DEFAULT 'pending';
ALTER TABLE claims MODIFY COLUMN status VARCHAR(20) NOT NULL DEFAULT 'pending';
INSERT IGNORE INTO settings (`key`,`value`) VALUES
('email_approval_subject','Bestlink Lost & Found - Account Approved'),
('email_approval_body','Hi {name},\n\nYour Bestlink Lost & Found Portal account has been APPROVED by OSAS/Admin.\nYou can now log in with your Student ID or email.\n\n- OSAS Office'),
('upload_allowed_ext','jpg,jpeg,png,webp'),
('upload_max_mb','5');
