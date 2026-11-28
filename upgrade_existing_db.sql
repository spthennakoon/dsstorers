-- Run ONLY if you already imported the first version of database.sql
USE ds_store;
ALTER TABLE users MODIFY role ENUM('admin','user','approver','issuer') NOT NULL DEFAULT 'user';
ALTER TABLE requests ADD COLUMN issuer_id INT DEFAULT NULL AFTER issued_at;
