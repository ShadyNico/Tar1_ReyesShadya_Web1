-- ============================================================
--  northwind_mysql.sql
--  Script de creación e inserción para MySQL / MariaDB
--  Compatible con XAMPP
--
--  Instrucciones:
--    1. Abrir phpMyAdmin en http://localhost/phpmyadmin
--    2. Crear una base de datos llamada: northwind
--    3. Seleccionarla e importar este archivo (Importar > SQL)
-- ============================================================

CREATE DATABASE IF NOT EXISTS northwind
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE northwind;

-- ─────────────────────────────────────────────────────────────
--  TABLA: categories
-- ─────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS categories (
  category_id   SMALLINT     NOT NULL AUTO_INCREMENT PRIMARY KEY,
  category_name VARCHAR(15)  NOT NULL,
  description   TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO categories (category_name, description) VALUES
('Beverages',    'Soft drinks, coffees, teas, beers, and ales'),
('Condiments',   'Sweet and savory sauces, relishes, spreads'),
('Confections',  'Desserts, candies, sweetbreads'),
('Dairy Products','Cheeses'),
('Grains/Cereals','Breads, crackers, pasta, cereal'),
('Meat/Poultry', 'Prepared meats'),
('Produce',      'Dried fruit and bean curd'),
('Seafood',      'Seaweed and fish');

-- ─────────────────────────────────────────────────────────────
--  TABLA: suppliers
-- ─────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS suppliers (
  supplier_id   SMALLINT     NOT NULL AUTO_INCREMENT PRIMARY KEY,
  company_name  VARCHAR(40)  NOT NULL,
  contact_name  VARCHAR(30),
  contact_title VARCHAR(30),
  city          VARCHAR(15),
  country       VARCHAR(15),
  phone         VARCHAR(24)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO suppliers (company_name, contact_name, contact_title, city, country, phone) VALUES
('Exotic Liquids',          'Charlotte Cooper',  'Purchasing Manager', 'London',      'UK',      '(171) 555-2222'),
('New Orleans Cajun Delights','Shelley Burke',   'Order Administrator','New Orleans', 'USA',     '(100) 555-4822'),
('Grandma Kelly''s Homestead','Regina Murphy',   'Sales Representative','Ann Arbor',  'USA',     '(313) 555-5735'),
('Tokyo Traders',           'Yoshi Nagase',      'Marketing Manager',  'Tokyo',       'Japan',   '(03) 3555-5011'),
('Cooperativa de Quesos',   'Antonio del Valle', 'Export Administrator','Oviedo',     'Spain',   '(98) 598 76 54'),
('Mayumi''s',               'Mayumi Ohno',       'Marketing Representative','Osaka',  'Japan',   '(06) 431-7877'),
('Pavlova Ltd.',             'Ian Devling',       'Marketing Manager',  'Melbourne',   'Australia','(03) 444-2343');

-- ─────────────────────────────────────────────────────────────
--  TABLA: products
-- ─────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS products (
  product_id      SMALLINT     NOT NULL AUTO_INCREMENT PRIMARY KEY,
  product_name    VARCHAR(40)  NOT NULL,
  supplier_id     SMALLINT,
  category_id     SMALLINT,
  unit_price      DECIMAL(10,2) DEFAULT 0.00,
  units_in_stock  SMALLINT     DEFAULT 0,
  units_on_order  SMALLINT     DEFAULT 0,
  reorder_level   SMALLINT     DEFAULT 0,
  discontinued    TINYINT(1)   NOT NULL DEFAULT 0,
  FOREIGN KEY (supplier_id)  REFERENCES suppliers(supplier_id),
  FOREIGN KEY (category_id)  REFERENCES categories(category_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO products (product_name, supplier_id, category_id, unit_price, units_in_stock, discontinued) VALUES
('Chai',                   1, 1, 18.00,  39,  0),
('Chang',                  1, 1, 19.00,  17,  0),
('Aniseed Syrup',          1, 2, 10.00,  13,  0),
('Chef Anton''s Cajun',    2, 2, 22.00,  53,  0),
('Grandma''s Boysenberry', 3, 2, 25.00, 120,  0),
('Uncle Bob''s Organic',   3, 7, 30.00,  15,  0),
('Queso Cabrales',         5, 4, 21.00,  22,  0),
('Queso Manchego',         5, 4, 38.00,  86,  0),
('Konbu',                  6, 8,  6.00,  24,  0),
('Tofu',                   6, 7, 23.25,  35,  0),
('Genen Shouyu',           6, 2, 15.50,  39,  1),
('Pavlova',                7, 3, 17.45,  29,  0);

-- ─────────────────────────────────────────────────────────────
--  TABLA: customers
-- ─────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS customers (
  customer_id   VARCHAR(5)   NOT NULL PRIMARY KEY,
  company_name  VARCHAR(40)  NOT NULL,
  contact_name  VARCHAR(30),
  contact_title VARCHAR(30),
  city          VARCHAR(15),
  country       VARCHAR(15),
  phone         VARCHAR(24)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO customers VALUES
('ALFKI','Alfreds Futterkiste',     'Maria Anders',     'Sales Representative','Berlin',     'Germany', '030-0074321'),
('ANATR','Ana Trujillo Emparedados','Ana Trujillo',     'Owner',               'México D.F.','Mexico',  '(5) 555-4729'),
('ANTON','Antonio Moreno Taquería', 'Antonio Moreno',   'Owner',               'México D.F.','Mexico',  '(5) 555-3932'),
('AROUT','Around the Horn',         'Thomas Hardy',     'Sales Representative','London',     'UK',      '(171) 555-7788'),
('BERGS','Berglunds snabbköp',      'Christina Berglund','Order Administrator','Luleå',      'Sweden',  '0921-12 34 65'),
('BLAUS','Blauer See Delikatessen', 'Hanna Moos',       'Sales Representative','Mannheim',   'Germany', '0621-08460'),
('BLONP','Blondel père et fils',    'Frédérique Citeaux','Marketing Manager',  'Strasbourg', 'France',  '88.60.15.31'),
('BOLID','Bólido Comidas',          'Martín Sommer',    'Owner',               'Madrid',     'Spain',   '(91) 555 22 82'),
('BONAP','Bon app''',               'Laurence Lebihan', 'Owner',               'Marseille',  'France',  '91.24.45.40'),
('BOTTM','Bottom-Dollar Markets',   'Elizabeth Lincoln','Accounting Manager',  'Tsawassen',  'Canada',  '(604) 555-4729');

-- ─────────────────────────────────────────────────────────────
--  TABLA: employees
-- ─────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS employees (
  employee_id  SMALLINT    NOT NULL AUTO_INCREMENT PRIMARY KEY,
  last_name    VARCHAR(20) NOT NULL,
  first_name   VARCHAR(10) NOT NULL,
  title        VARCHAR(30),
  city         VARCHAR(15),
  country      VARCHAR(15),
  hire_date    DATE,
  reports_to   SMALLINT,
  FOREIGN KEY (reports_to) REFERENCES employees(employee_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO employees (last_name, first_name, title, city, country, hire_date, reports_to) VALUES
('Davolio',   'Nancy',   'Sales Representative',     'Seattle', 'USA', '1992-05-01', 2),
('Fuller',    'Andrew',  'Vice President, Sales',    'Tacoma',  'USA', '1992-08-14', NULL),
('Leverling', 'Janet',   'Sales Representative',     'Kirkland','USA', '1992-04-01', 2),
('Peacock',   'Margaret','Sales Representative',     'Redmond', 'USA', '1993-05-03', 2),
('Buchanan',  'Steven',  'Sales Manager',            'London',  'UK',  '1993-10-17', 2),
('Suyama',    'Michael', 'Sales Representative',     'London',  'UK',  '1993-10-17', 5),
('King',      'Robert',  'Sales Representative',     'London',  'UK',  '1994-01-02', 5),
('Callahan',  'Laura',   'Inside Sales Coordinator', 'Seattle', 'USA', '1994-03-05', 2),
('Dodsworth', 'Anne',    'Sales Representative',     'London',  'UK',  '1994-11-15', 5);

-- ─────────────────────────────────────────────────────────────
--  TABLA: shippers
-- ─────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS shippers (
  shipper_id   SMALLINT    NOT NULL AUTO_INCREMENT PRIMARY KEY,
  company_name VARCHAR(40) NOT NULL,
  phone        VARCHAR(24)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO shippers VALUES
(1, 'Speedy Express',  '(503) 555-9831'),
(2, 'United Package',  '(503) 555-3199'),
(3, 'Federal Shipping','(503) 555-9931');

-- ─────────────────────────────────────────────────────────────
--  TABLA: orders
-- ─────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS orders (
  order_id       SMALLINT     NOT NULL AUTO_INCREMENT PRIMARY KEY,
  customer_id    VARCHAR(5),
  employee_id    SMALLINT,
  order_date     DATE,
  required_date  DATE,
  shipped_date   DATE,
  ship_via       SMALLINT,
  freight        DECIMAL(10,2) DEFAULT 0.00,
  ship_country   VARCHAR(15),
  FOREIGN KEY (customer_id) REFERENCES customers(customer_id),
  FOREIGN KEY (employee_id) REFERENCES employees(employee_id),
  FOREIGN KEY (ship_via)    REFERENCES shippers(shipper_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO orders (customer_id, employee_id, order_date, required_date, shipped_date, ship_via, freight, ship_country) VALUES
('VINET', 5, '1996-07-04','1996-08-01','1996-07-16', 3,  32.38,'France'),
('TOMSP', 6, '1996-07-05','1996-08-16','1996-07-10', 1,  11.61,'Germany'),
('HANAR', 4, '1996-07-08','1996-08-05','1996-07-12', 2,  65.83,'Brazil'),
('VICTE', 3, '1996-07-08','1996-08-05','1996-07-15', 1,  41.34,'France'),
('SUPRD', 4, '1996-07-09','1996-08-06','1996-07-11', 2,  51.30,'Belgium'),
('HANAR', 3, '1996-07-10','1996-07-24','1996-07-16', 2,  58.17,'Brazil'),
('CHOPS', 5, '1996-07-11','1996-08-08','1996-07-23', 2,  22.98,'Switzerland'),
('RICSU', 9, '1996-07-12','1996-08-09','1996-07-15', 3, 148.33,'Switzerland'),
('WELLI', 3, '1996-07-15','1996-08-12','1996-07-17', 2,  13.97,'Brazil'),
('HILAA', 4, '1996-07-16','1996-08-13','1996-07-22', 1,  81.91,'Venezuela');
