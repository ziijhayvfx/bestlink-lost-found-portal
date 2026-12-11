CREATE DATABASE IF NOT EXISTS bestlink_lost_found CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE bestlink_lost_found;
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id VARCHAR(30) UNIQUE,
  full_name VARCHAR(100) NOT NULL,
  email VARCHAR(150) UNIQUE NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  program_id INT DEFAULT NULL,
  role VARCHAR(20) NOT NULL DEFAULT 'student',
  status VARCHAR(20) NOT NULL DEFAULT 'pending',
  failed_attempts INT NOT NULL DEFAULT 0,
  locked_until DATETIME DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  report_type VARCHAR(20) NOT NULL,
  title VARCHAR(150) NOT NULL,
  category VARCHAR(60) NOT NULL,
  description TEXT,
  location VARCHAR(150) NOT NULL,
  date_event DATE NOT NULL,
  photo VARCHAR(255) DEFAULT NULL,
  pickup_code VARCHAR(20) DEFAULT NULL UNIQUE,
  status VARCHAR(20) NOT NULL DEFAULT 'pending',
  reported_by INT NOT NULL,
  approved_by INT NULL,
  returned_by INT DEFAULT NULL,
  returned_at DATETIME DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (reported_by) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL,
  FOREIGN KEY (returned_by) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_type_status (report_type, status),
  INDEX idx_category (category),
  FULLTEXT idx_search (title, description, location)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS claims (
  id INT AUTO_INCREMENT PRIMARY KEY,
  claim_code VARCHAR(20) NULL UNIQUE,
  item_id INT NOT NULL,
  claimant_id INT NOT NULL,
  lost_report_id INT NULL COMMENT 'optional link to claimant lost report for match context',
  answer_contents TEXT COMMENT 'claimant answer: what is inside?',
  answer_marking TEXT COMMENT 'claimant answer: identifying markings',
  proof_photo VARCHAR(255) DEFAULT NULL,
  match_score INT DEFAULT 0,
  status VARCHAR(20) NOT NULL DEFAULT 'pending',
  release_note TEXT,
  verified_by INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE,
  FOREIGN KEY (claimant_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (lost_report_id) REFERENCES items(id) ON DELETE SET NULL,
  FOREIGN KEY (verified_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS item_comments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  item_id INT NOT NULL,
  user_id INT NOT NULL,
  parent_id INT DEFAULT NULL,
  comment TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (parent_id) REFERENCES item_comments(id) ON DELETE CASCADE,
  INDEX idx_item (item_id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS notifications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  title VARCHAR(150) NOT NULL,
  message TEXT,
  link VARCHAR(255) DEFAULT NULL,
  is_read TINYINT(1) DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_user_read (user_id, is_read)
) ENGINE=InnoDB;
INSERT INTO users (student_id, full_name, email, password_hash, role, status) VALUES
('ADMIN-001', 'System Admin', 'admin@example.com', 'CHANGE_ME_SET_A_STRONG_PASSWORD_HASH', 'admin', 'approved'),
('OSAS-001', 'OSAS Staff', 'osas@example.com', 'CHANGE_ME_SET_A_STRONG_PASSWORD_HASH', 'osas', 'approved')
ON DUPLICATE KEY UPDATE email=email;
CREATE TABLE IF NOT EXISTS categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(60) UNIQUE NOT NULL,
  icon VARCHAR(20) DEFAULT 'box',
  is_active TINYINT(1) DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS settings (
  `key` VARCHAR(50) PRIMARY KEY,
  `value` TEXT NOT NULL,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;
INSERT IGNORE INTO categories (name, icon) VALUES
('Wallet','wallet'),('ID / Cards','file'),('Bottle / Tumbler','box'),
('Electronics','dashboard'),('Phone','box'),('Keys','key'),
('Umbrella','umbrella'),('Bag','box'),('Clothing','box'),
('Books','book'),('Calculator','box'),('Accessories','box'),
('Documents','file'),('Others','box');
INSERT IGNORE INTO settings (`key`,`value`) VALUES
('match_category_weight','30'),
('match_keyword_weight','30'),
('match_location_weight','20'),
('match_date_weight','20'),
('match_threshold','40'),
('email_approval_subject','Bestlink Lost & Found - Account Approved'),
('email_approval_body','Hi {name},\n\nYour Bestlink Lost & Found Portal account has been APPROVED by OSAS/Admin.\n\nLog in here:\n{site_url}\n\nYour username: {username}\nSet your password with one click (valid for 24 hours):\n{login_link}\n\nFor your security, we recommend changing your password after your first login via My Profile.\n\n- OSAS Office'),
('upload_allowed_ext','jpg,jpeg,png,webp'),
('upload_max_mb','5'),
('smtp_enabled','0'),
('smtp_host','smtp.gmail.com'),
('smtp_port','587'),
('smtp_user',''),
('smtp_pass',''),
('smtp_from','osas@bestlink.edu.ph'),
('smtp_from_name','Bestlink OSAS - Lost & Found'),
('archive_days','30'),
('per_page','10'),
('login_max_attempts','5'),
('login_lockout_minutes','15');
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
CREATE TABLE IF NOT EXISTS announcements (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(150) NOT NULL,
  body TEXT NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  image VARCHAR(255) DEFAULT NULL,
  created_by INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS remember_tokens (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  selector VARCHAR(24) NOT NULL UNIQUE,
  validator_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS password_resets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  token_hash CHAR(64) NOT NULL UNIQUE,
  expires_at DATETIME NOT NULL,
  used TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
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
INSERT IGNORE INTO item_statuses (`key`,label,color,sort_order) VALUES
('pending','Pending Approval','yellow',1),
('listed','Listed','blue',2),
('at_office','Please Claim at the Office','orange',3),
('claimed','Claimed','orange',4),
('returned','Returned','green',5),
('rejected','Rejected','red',6),
('archived','Archived','gray',7);
INSERT IGNORE INTO claim_statuses (`key`,label,color) VALUES
('pending','Pending Verification','yellow'),
('need_proof','Need More Proof','orange'),
('approved','Approved','green'),
('rejected','Rejected','red'),
('released','Released - Picked Up','green');
INSERT IGNORE INTO report_types (`key`,label) VALUES
('lost','Lost'),('found','Found');
CREATE TABLE IF NOT EXISTS programs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(20) NOT NULL UNIQUE,
  name VARCHAR(140) NOT NULL,
  level VARCHAR(20) NOT NULL DEFAULT 'college',
  is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;
INSERT IGNORE INTO programs (code,name,level) VALUES
('HUMSS','Humanities and Social Sciences','shs'),
('GAS','General Academic Strand','shs'),
('PA','Performing Arts','shs'),
('STEM','Science, Technology, Engineering and Mathematics','shs'),
('ABM','Accountancy, Business and Management','shs'),
('ICT-CP','Information and Communications Technology - Programming','shs'),
('ICT-HW','Information and Communications Technology - Hardware','shs'),
('HECF','Home Economics - Culinary Arts and Food Services','shs'),
('HEHRS','Home Economics - Hotel and Restaurant Services','shs'),
('HEHO','Home Economics - Hotel Operation','shs'),
('HETEM','Home Economics - Tourism and Event Management','shs'),
('ICT-ANIM','Information Communications and Technology - Animation','shs'),
('ICT-VG','Information Communications and Technology - Visual Graphics','shs'),
('ICT-CCS','Information Communications and Technology - Contact Center Services','shs'),
('STEM-PBM','STEM - Pre-Baccalaureate Maritime','shs'),
('SSHS-ACAD','SSHS - Academic','shs'),
('SSHS-TECH','SSHS - TechPro','shs'),
('BLIS','Bachelor in Library Information Science','college'),
('BSCPE','Bachelor of Science in Computer Engineering','college'),
('BSP','Bachelor of Science in Psychology','college'),
('BSIT','Bachelor of Science in Information Technology','college'),
('BEED','Bachelor of Elementary Education','college'),
('BTLED','Bachelor of Technology and Livelihood Education','college'),
('BSED-FIL','Bachelor of Secondary Education major in Filipino','college'),
('BSED-ENG','Bachelor of Secondary Education major in English','college'),
('BSED-VAL','Bachelor of Secondary Education major in Values','college'),
('BSED-SOC','Bachelor of Secondary Education major in Social Studies','college'),
('BSED-SCI','Bachelor of Secondary Education major in Science','college'),
('BSED-MATH','Bachelor of Secondary Education major in Mathematics','college'),
('BPED','Bachelor in Physical Education','college'),
('BSCRIM','Bachelor of Science in Criminology','college'),
('BSAIS','Bachelor of Science in Accounting Information System','college'),
('BSENTREP','Bachelor of Science in Entrepreneurship','college'),
('BSBA-MM','Bachelor of Science in Business Administration major in Marketing Management','college'),
('BSBA-HRM','Bachelor of Science in Business Administration major in Human Resource Management','college'),
('BSOA','Bachelor of Science in Office Administration','college'),
('BSTM','Bachelor of Science in Tourism Management','college'),
('BSHM','Bachelor of Science in Hospitality Management','college'),
('CPE','Certificate of Professional Education','college'),
('BSBA-FM','Bachelor of Science in Business Administration major in Financial Management','college');
