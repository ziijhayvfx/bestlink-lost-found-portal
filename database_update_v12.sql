CREATE TABLE IF NOT EXISTS item_comments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  item_id INT NOT NULL,
  user_id INT NOT NULL,
  comment TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_item (item_id)
) ENGINE=InnoDB;
SET @has_proof := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='claims' AND COLUMN_NAME='proof_photo');
SET @alter_sql := IF(@has_proof=0,'ALTER TABLE claims ADD COLUMN proof_photo VARCHAR(255) DEFAULT NULL AFTER answer_marking','SELECT 1');
PREPARE stmt FROM @alter_sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
INSERT IGNORE INTO item_statuses (`key`,label,color,sort_order) VALUES ('at_office','Please Claim at the Office','orange',3);
UPDATE item_statuses SET sort_order=4 WHERE `key`='claimed';
UPDATE item_statuses SET sort_order=5 WHERE `key`='returned';
UPDATE item_statuses SET sort_order=6 WHERE `key`='rejected';
UPDATE item_statuses SET sort_order=7 WHERE `key`='archived';
