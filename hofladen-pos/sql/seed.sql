USE hofladen_pos;

INSERT INTO users(username,password_hash,full_name,role) VALUES
('kasse', PASSWORD('kasse123'), 'Max Mustermann', 'cashier'),
('admin', PASSWORD('admin123'), 'Admin Hofladen', 'admin');

-- Hinweis: In Produktion bcrypt verwenden. Unten ändern wir auf PHP-Seite zu password_hash.

INSERT INTO customers(customer_no,name,street,zip,city,email) VALUES
('10001','Bäckerei Sonnig','Dorfstraße 1','42103','Wuppertal','info@baeckerei.de'),
('10002','Kita Regenbogen','Wiesenweg 5','44135','Dortmund','kita@stadt.de');

INSERT INTO categories(name) VALUES ('Eigenprodukte'),('Kommissionsware'),('Zukaufprodukte');

INSERT INTO products(sku,name,category_id,unit,price_gross,tax_rate,min_stock,stock) VALUES
('A100','Kartoffeln',1,'kg',3.45,7.00,15,19.5),
('A101','Grüne Gurke',1,'St',1.06,7.00,15,37),
('A102','Himbeeren',1,'Schale',2.99,7.00,20,24),
('B200','Kotelett',3,'St',3.50,7.00,20,2),
('B201','Salami',3,'St',2.20,7.00,20,22);
