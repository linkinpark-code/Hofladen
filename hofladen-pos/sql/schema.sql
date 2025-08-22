-- Datenbank anlegen
CREATE DATABASE IF NOT EXISTS hofladen_pos
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE hofladen_pos;

-- Benutzer
CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) UNIQUE NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  full_name VARCHAR(100) NOT NULL,
  role ENUM('cashier','admin') DEFAULT 'cashier',
  active TINYINT(1) DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Kunden
CREATE TABLE customers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  customer_no VARCHAR(20) UNIQUE NOT NULL,
  name VARCHAR(120) NOT NULL,
  street VARCHAR(120),
  zip VARCHAR(10),
  city VARCHAR(80),
  email VARCHAR(120),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Kategorien (optional)
CREATE TABLE categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL
);

-- Artikel
CREATE TABLE products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  sku VARCHAR(30) UNIQUE NOT NULL,
  name VARCHAR(150) NOT NULL,
  category_id INT NULL,
  unit ENUM('St','kg','g','L','Schale') DEFAULT 'St',
  price_gross DECIMAL(10,2) NOT NULL,
  tax_rate DECIMAL(4,2) NOT NULL DEFAULT 7.00, -- 7% oder 19%
  min_stock DECIMAL(10,3) DEFAULT 0,
  stock DECIMAL(10,3) DEFAULT 0,
  FOREIGN KEY (category_id) REFERENCES categories(id)
);

-- Verkäufe (Kassenbelege + Lieferscheine)
CREATE TABLE sales (
  id INT AUTO_INCREMENT PRIMARY KEY,
  doc_no VARCHAR(30) UNIQUE NOT NULL,        -- fortlaufende Nummer
  doc_type ENUM('BON','LS') NOT NULL,        -- Barbon / Lieferschein
  payment_method ENUM('Bar','EC','Kreditkarte','Rechnung') NOT NULL,
  discount_percent DECIMAL(5,2) DEFAULT 0,
  user_id INT NOT NULL,
  customer_id INT NULL,                       -- für Lieferschein/Rechnung
  subtotal_gross DECIMAL(10,2) NOT NULL,
  tax_total DECIMAL(10,2) NOT NULL,
  total_gross DECIMAL(10,2) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (customer_id) REFERENCES customers(id)
);

-- Verkaufspositionen
CREATE TABLE sale_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  sale_id INT NOT NULL,
  product_id INT NOT NULL,
  qty DECIMAL(10,3) NOT NULL,
  price_gross DECIMAL(10,2) NOT NULL,
  tax_rate DECIMAL(4,2) NOT NULL,
  line_total_gross DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (sale_id) REFERENCES sales(id),
  FOREIGN KEY (product_id) REFERENCES products(id)
);

-- Fortlaufende Nummern (pro Jahr)
CREATE TABLE sequences (
  id INT AUTO_INCREMENT PRIMARY KEY,
  year INT NOT NULL,
  last_no INT NOT NULL DEFAULT 0,
  UNIQUE(year)
);
