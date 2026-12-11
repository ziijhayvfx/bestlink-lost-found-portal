USE bestlink_lost_found;
CREATE TABLE IF NOT EXISTS categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(60) UNIQUE NOT NULL,
  icon VARCHAR(20) DEFAULT 'box',
  is_active TINYINT(1) DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS settings (
  `key` VARCHAR(50) PRIMARY KEY,
  `value` VARCHAR(100) NOT NULL,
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
('match_threshold','40');
