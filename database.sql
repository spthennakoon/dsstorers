CREATE DATABASE IF NOT EXISTS ds_store CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ds_store;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  full_name VARCHAR(120) NOT NULL,
  division VARCHAR(120) DEFAULT '',
  role ENUM('admin','user','approver','issuer') NOT NULL DEFAULT 'user',
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(30) NOT NULL UNIQUE,
  name VARCHAR(150) NOT NULL,
  unit VARCHAR(30) NOT NULL DEFAULT 'Nos',
  stock_qty INT NOT NULL DEFAULT 0,
  active TINYINT(1) NOT NULL DEFAULT 1
);

CREATE TABLE IF NOT EXISTS requests (
  id INT AUTO_INCREMENT PRIMARY KEY,
  req_no VARCHAR(30) DEFAULT NULL,
  user_id INT NOT NULL,
  req_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  remarks VARCHAR(255) DEFAULT '',
  status ENUM('pending','approved','rejected','issued') NOT NULL DEFAULT 'pending',
  approver_id INT DEFAULT NULL,
  decided_at DATETIME DEFAULT NULL,
  approver_remarks VARCHAR(255) DEFAULT '',
  issue_at DATETIME DEFAULT NULL,      -- store's planned goods issuing time
  issued_at DATETIME DEFAULT NULL,     -- actual time marked as issued
  issuer_id INT DEFAULT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (approver_id) REFERENCES users(id)
);

CREATE TABLE IF NOT EXISTS request_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  request_id INT NOT NULL,
  item_id INT NOT NULL,
  qty_requested INT NOT NULL,
  qty_approved INT DEFAULT NULL,
  FOREIGN KEY (request_id) REFERENCES requests(id) ON DELETE CASCADE,
  FOREIGN KEY (item_id) REFERENCES items(id)
);

CREATE TABLE IF NOT EXISTS settings (
  skey VARCHAR(50) PRIMARY KEY,
  sval VARCHAR(255) NOT NULL
);

INSERT IGNORE INTO settings (skey,sval) VALUES ('req_start_day','1'),('req_end_day','10');

INSERT IGNORE INTO items (code,name,unit,stock_qty) VALUES
('STN-001','A4 Paper (Ream)','Ream',100),
('STN-002','Ball Point Pen (Blue)','Nos',500),
('STN-003','File Cover','Nos',300);
