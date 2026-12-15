-- Smile Barcode Inventory System — MySQL schema
-- Run once in Laragon phpMyAdmin or: mysql -u root < inventory/sql/schema.sql

CREATE DATABASE IF NOT EXISTS smile_barcode
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE smile_barcode;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS sale_items;
DROP TABLE IF EXISTS sales;
DROP TABLE IF EXISTS return_items;
DROP TABLE IF EXISTS returns_hdr;
DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS product_stock;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS stock_movements;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS warehouses;
DROP TABLE IF EXISTS suppliers;
DROP TABLE IF EXISTS customers;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS settings;
DROP TABLE IF EXISTS expenses;
DROP TABLE IF EXISTS activity;
DROP TABLE IF EXISTS serials;
DROP TABLE IF EXISTS purchases;
DROP TABLE IF EXISTS shifts;
DROP TABLE IF EXISTS stocktakes;
DROP TABLE IF EXISTS data_docs;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
  id INT UNSIGNED NOT NULL PRIMARY KEY,
  username VARCHAR(80) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role VARCHAR(20) NOT NULL DEFAULT 'staff',
  status VARCHAR(20) NOT NULL DEFAULT 'active',
  permissions_json JSON NULL,
  created_at DATETIME NULL
) ENGINE=InnoDB;

CREATE TABLE settings (
  setting_key VARCHAR(64) NOT NULL PRIMARY KEY,
  setting_value TEXT NOT NULL
) ENGINE=InnoDB;

CREATE TABLE categories (
  id INT UNSIGNED NOT NULL PRIMARY KEY,
  name VARCHAR(120) NOT NULL UNIQUE,
  created_at DATETIME NULL,
  updated_at DATETIME NULL,
  updated_by VARCHAR(80) NULL
) ENGINE=InnoDB;

CREATE TABLE warehouses (
  id INT UNSIGNED NOT NULL PRIMARY KEY,
  name VARCHAR(120) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE suppliers (
  id INT UNSIGNED NOT NULL PRIMARY KEY,
  name VARCHAR(160) NOT NULL,
  phone VARCHAR(60) NULL,
  note TEXT NULL,
  created_at DATETIME NULL
) ENGINE=InnoDB;

CREATE TABLE products (
  id INT UNSIGNED NOT NULL PRIMARY KEY,
  code VARCHAR(40) NOT NULL UNIQUE,
  name VARCHAR(200) NOT NULL,
  category VARCHAR(120) NOT NULL DEFAULT '',
  model VARCHAR(120) NOT NULL DEFAULT '',
  unit VARCHAR(20) NOT NULL DEFAULT 'pcs',
  cost DECIMAL(12,2) NOT NULL DEFAULT 0,
  price DECIMAL(12,2) NOT NULL DEFAULT 0,
  quantity INT NOT NULL DEFAULT 0,
  reorder_level INT NOT NULL DEFAULT 5,
  supplier VARCHAR(160) NOT NULL DEFAULT '',
  description TEXT NULL,
  retail_barcode VARCHAR(40) NOT NULL DEFAULT '',
  expiry_date DATE NULL,
  warehouse VARCHAR(120) NOT NULL DEFAULT 'Main',
  pieces_per_box INT NOT NULL DEFAULT 0,
  box_price DECIMAL(12,2) NOT NULL DEFAULT 0,
  track_serial TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NULL,
  extra_json JSON NULL
) ENGINE=InnoDB;

CREATE TABLE product_stock (
  product_id INT UNSIGNED NOT NULL,
  warehouse VARCHAR(120) NOT NULL,
  qty INT NOT NULL DEFAULT 0,
  PRIMARY KEY (product_id, warehouse),
  CONSTRAINT fk_stock_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE customers (
  id INT UNSIGNED NOT NULL PRIMARY KEY,
  name VARCHAR(160) NOT NULL,
  gender VARCHAR(20) NOT NULL DEFAULT '',
  phone VARCHAR(60) NOT NULL DEFAULT '',
  address VARCHAR(255) NOT NULL DEFAULT '',
  status VARCHAR(20) NOT NULL DEFAULT 'active',
  created_by VARCHAR(80) NULL,
  created_at DATETIME NULL
) ENGINE=InnoDB;

CREATE TABLE sales (
  id INT UNSIGNED NOT NULL PRIMARY KEY,
  invoice_no VARCHAR(40) NOT NULL UNIQUE,
  created_at DATETIME NULL,
  user_name VARCHAR(80) NULL,
  subtotal DECIMAL(12,2) NOT NULL DEFAULT 0,
  discount_type VARCHAR(20) NOT NULL DEFAULT 'percent',
  discount_value DECIMAL(12,2) NOT NULL DEFAULT 0,
  discount_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
  tax_rate DECIMAL(8,2) NOT NULL DEFAULT 0,
  tax_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
  total DECIMAL(12,2) NOT NULL DEFAULT 0,
  payment_type VARCHAR(40) NOT NULL DEFAULT 'cash',
  amount_paid DECIMAL(12,2) NOT NULL DEFAULT 0,
  change_due DECIMAL(12,2) NOT NULL DEFAULT 0,
  profit DECIMAL(12,2) NULL,
  customer_id INT UNSIGNED NULL,
  customer_name VARCHAR(160) NULL,
  warehouse VARCHAR(120) NULL,
  shift_id INT UNSIGNED NULL,
  voided TINYINT(1) NOT NULL DEFAULT 0,
  extra_json JSON NULL
) ENGINE=InnoDB;

CREATE TABLE sale_items (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  sale_id INT UNSIGNED NOT NULL,
  line_no INT UNSIGNED NOT NULL DEFAULT 0,
  product_id INT UNSIGNED NULL,
  code VARCHAR(40) NULL,
  name VARCHAR(200) NULL,
  price DECIMAL(12,2) NOT NULL DEFAULT 0,
  cost DECIMAL(12,2) NOT NULL DEFAULT 0,
  quantity DECIMAL(12,3) NOT NULL DEFAULT 0,
  line_total DECIMAL(12,2) NOT NULL DEFAULT 0,
  extra_json JSON NULL,
  CONSTRAINT fk_sale_items_sale FOREIGN KEY (sale_id) REFERENCES sales(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE stock_movements (
  id INT UNSIGNED NOT NULL PRIMARY KEY,
  product_id INT UNSIGNED NULL,
  product_code VARCHAR(40) NULL,
  product_name VARCHAR(200) NULL,
  type VARCHAR(40) NOT NULL,
  change_qty INT NOT NULL,
  quantity_after INT NOT NULL DEFAULT 0,
  note VARCHAR(255) NULL,
  user_name VARCHAR(80) NULL,
  warehouse VARCHAR(120) NULL,
  created_at DATETIME NULL,
  extra_json JSON NULL
) ENGINE=InnoDB;

CREATE TABLE returns_hdr (
  id INT UNSIGNED NOT NULL PRIMARY KEY,
  return_no VARCHAR(40) NULL,
  sale_id INT UNSIGNED NULL,
  invoice_no VARCHAR(40) NULL,
  created_at DATETIME NULL,
  user_name VARCHAR(80) NULL,
  warehouse VARCHAR(120) NULL,
  refund DECIMAL(12,2) NOT NULL DEFAULT 0,
  payment_type VARCHAR(40) NULL,
  shift_id INT UNSIGNED NULL,
  data_json JSON NOT NULL
) ENGINE=InnoDB;

CREATE TABLE expenses (
  id INT UNSIGNED NOT NULL PRIMARY KEY,
  spent_on VARCHAR(40) NULL,
  category VARCHAR(80) NULL,
  amount DECIMAL(12,2) NOT NULL DEFAULT 0,
  note TEXT NULL,
  created_at DATETIME NULL,
  user_name VARCHAR(80) NULL,
  counter_name VARCHAR(80) NULL
) ENGINE=InnoDB;

CREATE TABLE activity (
  id INT UNSIGNED NOT NULL PRIMARY KEY,
  created_at DATETIME NULL,
  user_name VARCHAR(80) NULL,
  counter_name VARCHAR(80) NULL,
  action VARCHAR(80) NULL,
  detail TEXT NULL
) ENGINE=InnoDB;

CREATE TABLE serials (
  id INT UNSIGNED NOT NULL PRIMARY KEY,
  data_json JSON NOT NULL
) ENGINE=InnoDB;

CREATE TABLE orders (
  id INT UNSIGNED NOT NULL PRIMARY KEY,
  data_json JSON NOT NULL
) ENGINE=InnoDB;

CREATE TABLE purchases (
  id INT UNSIGNED NOT NULL PRIMARY KEY,
  data_json JSON NOT NULL
) ENGINE=InnoDB;

CREATE TABLE shifts (
  id INT UNSIGNED NOT NULL PRIMARY KEY,
  data_json JSON NOT NULL
) ENGINE=InnoDB;

CREATE TABLE stocktakes (
  id INT UNSIGNED NOT NULL PRIMARY KEY,
  data_json JSON NOT NULL
) ENGINE=InnoDB;

-- Seed admin if empty after schema-only install (password is not the classroom default)
INSERT INTO users (id, username, password_hash, role, status, permissions_json, created_at)
VALUES (
  1,
  'admin',
  '$2y$12$Hq9aJ.bLyVYu9ovMSwxUce4Pzl1z2wT7Vk5CtXk4wVFBW32NGhILm',
  'admin',
  'active',
  '[]',
  NOW()
) ON DUPLICATE KEY UPDATE username = username;

INSERT INTO settings (setting_key, setting_value) VALUES
  ('tax_rate', '10'),
  ('company_name', 'Smile Group Co., Ltd.'),
  ('department', 'Inventory Warehouse')
ON DUPLICATE KEY UPDATE setting_key = setting_key;

INSERT INTO warehouses (id, name) VALUES (1, 'Main')
ON DUPLICATE KEY UPDATE name = name;
