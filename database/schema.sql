-- Bar Italia Order App - MySQL schema + full menu seed
-- OPTIONAL: you do NOT need this if you use install.php (recommended).
-- Import in phpMyAdmin only if you prefer manual setup. Select your database first.

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS users (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_code VARCHAR(30) NOT NULL UNIQUE, name VARCHAR(100) NOT NULL DEFAULT '', role VARCHAR(20) NOT NULL DEFAULT 'staff', is_active TINYINT NOT NULL DEFAULT 1, created_at DATETIME NULL, last_login_at DATETIME NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS categories (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL, sort_order INT NOT NULL DEFAULT 0) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS menu_items (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, category_id INT NOT NULL, name VARCHAR(160) NOT NULL, variant VARCHAR(120) NOT NULL DEFAULT '', description VARCHAR(255) NOT NULL DEFAULT '', price DECIMAL(10,2) NOT NULL DEFAULT 0, is_available TINYINT NOT NULL DEFAULT 1, is_popular TINYINT NOT NULL DEFAULT 0, sort_order INT NOT NULL DEFAULT 0, INDEX idx_menu_cat (category_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS orders (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, order_code VARCHAR(30) NOT NULL DEFAULT '', table_no VARCHAR(30) NOT NULL, guest_count INT NOT NULL DEFAULT 1, user_id INT NULL, user_code VARCHAR(30) NOT NULL DEFAULT '', status VARCHAR(20) NOT NULL DEFAULT 'new', note VARCHAR(500) NOT NULL DEFAULT '', allergy_note VARCHAR(500) NOT NULL DEFAULT '', subtotal DECIMAL(10,2) NOT NULL DEFAULT 0, total DECIMAL(10,2) NOT NULL DEFAULT 0, created_at DATETIME NULL, updated_at DATETIME NULL, served_at DATETIME NULL, paid_at DATETIME NULL, INDEX idx_orders_status (status), INDEX idx_orders_created (created_at), INDEX idx_orders_table (table_no)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS order_items (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, order_id INT NOT NULL, menu_item_id INT NULL, category_name VARCHAR(100) NOT NULL DEFAULT '', name VARCHAR(160) NOT NULL, variant VARCHAR(120) NOT NULL DEFAULT '', unit_price DECIMAL(10,2) NOT NULL DEFAULT 0, qty INT NOT NULL DEFAULT 1, line_total DECIMAL(10,2) NOT NULL DEFAULT 0, note VARCHAR(255) NOT NULL DEFAULT '', created_at DATETIME NULL, INDEX idx_items_order (order_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS order_events (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, order_id INT NOT NULL, user_code VARCHAR(30) NOT NULL DEFAULT '', event VARCHAR(60) NOT NULL, detail VARCHAR(500) NOT NULL DEFAULT '', created_at DATETIME NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO users (user_code,name,role,is_active,created_at) VALUES ('ADMIN','Admin','admin',1,NOW()),('MD-001','Md','staff',1,NOW());

INSERT INTO categories (id,name,sort_order) VALUES (1,'Caffè & Hot Drinks',1);
INSERT INTO menu_items (category_id,name,variant,description,price,is_available,is_popular,sort_order) VALUES
(1,'Espresso','Regular','',3.00,1,1,1),
(1,'Espresso','Large','',4.20,1,0,2),
(1,'Cappuccino','Regular','',3.80,1,1,3),
(1,'Cappuccino','Large','',4.40,1,0,4),
(1,'Caffè Latte','Regular','',3.80,1,1,5),
(1,'Caffè Latte','Large','',4.40,1,0,6),
(1,'Mocha','Regular','',4.00,1,0,7),
(1,'Mocha','Large','',4.60,1,0,8),
(1,'White Coffee','Regular','',3.80,1,0,9),
(1,'White Coffee','Large','',4.40,1,0,10),
(1,'Black Coffee','Regular','',3.80,1,0,11),
(1,'Black Coffee','Large','',4.40,1,0,12),
(1,'Tea','','',3.00,1,0,13),
(1,'Herbal Tea','','',3.80,1,0,14),
(1,'Hot Chocolate','','',4.20,1,0,15),
(1,'Canarino','','Hot water with lemon, with or without fresh parsley or ginger',3.00,1,0,16),
(1,'Add honey','Extra','',0.50,1,0,17),
(1,'Add syrup','Extra','',1.20,1,0,18),
(1,'Decaffeinated','Extra','',0.50,1,0,19),
(1,'Oat, soya or almond milk','Extra','',0.80,1,0,20);

INSERT INTO categories (id,name,sort_order) VALUES (2,'Breakfast',2);
INSERT INTO menu_items (category_id,name,variant,description,price,is_available,is_popular,sort_order) VALUES
(2,'Live Natural Yoghurt','V','With granola, berries & honey',6.80,1,0,1),
(2,'Freshly Baked Croissant','','With prosciutto cotto & cheddar',6.20,1,1,2),
(2,'Sourdough Roll','With Italian sausage','',6.80,1,0,3),
(2,'Sourdough Roll','With streaky bacon','',6.80,1,0,4),
(2,'Sourdough Roll','With free-range fried egg (V)','',6.20,1,0,5),
(2,'Toast','With butter, jam or Marmite (V)','',4.50,1,0,6),
(2,'Toast','With avocado & streaky bacon','',9.50,1,0,7),
(2,'Toast','With avocado, poached egg & flaky chilli (V)','',9.50,1,0,8),
(2,'Toast','With smoked salmon & scrambled egg','',12.50,1,0,9),
(2,'Bagel','Scottish smoked salmon & cream cheese','',8.80,1,0,10),
(2,'Bagel','Pancetta bacon & smashed avocado','',9.80,1,0,11),
(2,'Freshly Baked Pastries','V','',4.20,1,1,12);

INSERT INTO categories (id,name,sort_order) VALUES (3,'Cicchetti',3);
INSERT INTO menu_items (category_id,name,variant,description,price,is_available,is_popular,sort_order) VALUES
(3,'Sicilian Marinated Olives','VG','',4.70,1,0,1),
(3,'Arancini','','Saffron & mozzarella',7.60,1,0,2),
(3,'Parmesan & Truffle Fries','','',7.60,1,1,3),
(3,'Fries','V','',6.40,1,1,4),
(3,'Tricolore','V','',11.00,1,0,5),
(3,'Bruschetta','VG','',8.20,1,0,6),
(3,'Crispy Calabrian Chicken Strips','','With hot honey & spicy mayo',11.20,1,0,7),
(3,'Caesar Salad','','',10.40,1,0,8),
(3,'Caesar Salad','With chicken & bacon','',16.20,1,0,9);

INSERT INTO categories (id,name,sort_order) VALUES (4,'Panini e Wraps',4);
INSERT INTO menu_items (category_id,name,variant,description,price,is_available,is_popular,sort_order) VALUES
(4,'Chicken Milanese Panino','','The famous Bar Italia. Tomato, lettuce & mayonnaise in a toasted ciabatta',13.50,1,1,1),
(4,'Sourdough Roll','Salame, prosciutto cotto or mortadella','',7.30,1,0,2),
(4,'Sourdough Roll','Prosciutto crudo','',8.50,1,0,3),
(4,'Mozzarella, Tomato & Basil','V','Extra virgin olive oil, toasted ciabatta',9.80,1,0,4),
(4,'Add prosciutto crudo','Extra','',4.20,1,0,5),
(4,'Add salame, cotto or mortadella','Extra','',4.00,1,0,6),
(4,'Beef Ragù & Mozzarella','','Beef ragù, mozzarella, pickled shallots & garlic aioli in a toasted ciabatta',13.50,1,0,7),
(4,'Toasted Focaccia','','Prosciutto crudo & mozzarella',12.50,1,0,8),
(4,'Ham & Cheese Toastie','','On toasted focaccia',8.50,1,0,9),
(4,'Chicken Milanese Caesar Wrap','','',13.50,1,0,10);

INSERT INTO categories (id,name,sort_order) VALUES (5,'Pasta',5);
INSERT INTO menu_items (category_id,name,variant,description,price,is_available,is_popular,sort_order) VALUES
(5,'Spaghetti Aglio e Olio','VG','With peperoncino',14.80,1,0,1),
(5,'Penne Arrabbiata','VG','',15.80,1,0,2),
(5,'Linguine al Pesto','','',16.20,1,0,3),
(5,'Spaghetti Napoli','VG','',14.80,1,0,4),
(5,'Rigatoni Carbonara','','',17.50,1,1,5),
(5,'Home-Made Lasagne','','',17.80,1,1,6),
(5,'Spaghetti Bolognese','','',19.00,1,1,7);

INSERT INTO categories (id,name,sort_order) VALUES (6,'Pizza',6);
INSERT INTO menu_items (category_id,name,variant,description,price,is_available,is_popular,sort_order) VALUES
(6,'Bianca','VG','Rosemary, garlic, extra virgin olive oil',14.50,1,0,1),
(6,'Marinara','','Tomato, garlic, anchovies, olive oil',15.50,1,0,2),
(6,'Semplice','V','Mozzarella, garlic & olive oil',15.00,1,0,3),
(6,'Margherita','V','Mozzarella, tomato & basil',16.50,1,1,4),
(6,'Prosciutto e Funghi','','Prosciutto cotto, mushroom, olives, mozzarella & tomato',17.50,1,0,5),
(6,'Verdura','','Roasted peppers, red onion, aubergine, pesto, cherry tomatoes, mozzarella, tomato & basil',16.80,1,0,6),
(6,'Quattro Formaggi','','Gorgonzola, taleggio, parmesan, mozzarella & tomato',17.80,1,0,7),
(6,'Americana','','Spicy salame, fresh chilli, mozzarella & tomato',16.80,1,0,8),
(6,'Quattro Stagioni','','Prosciutto cotto, artichoke, olives, mushroom & mozzarella',17.50,1,0,9),
(6,'Parma','','Parma ham, wild rocket, mozzarella & tomato',18.00,1,0,10),
(6,'Tonno e Cipolla','','Tomato, mozzarella, tuna & red onion',17.50,1,0,11),
(6,'Piccante','','Tomato, mozzarella, pepperoni, hot peppers, burrata, hot honey',17.50,1,0,12),
(6,'Pizza Fritta','','Fried pizza: tomato, mozzarella, ham, basil, parmesan',16.80,1,0,13),
(6,'Extra Toppings','From','Price from £3.20 — write the topping in the item note',3.20,1,0,14);

INSERT INTO categories (id,name,sort_order) VALUES (7,'Dolce',7);
INSERT INTO menu_items (category_id,name,variant,description,price,is_available,is_popular,sort_order) VALUES
(7,'Home-Made Tiramisù','V','Made with Bar Italia award-winning coffee',7.20,1,1,1),
(7,'Cannoli Siciliani','Small (V)','',3.80,1,0,2),
(7,'Cannoli Siciliani','Large (V)','',4.80,1,0,3),
(7,'Pastel de Nata','V','',4.80,1,0,4),
(7,'Torta della Nonna','V','',5.80,1,0,5),
(7,'Crostata al Limone','V','',5.80,1,0,6),
(7,'Sfogliatella','','',6.00,1,0,7),
(7,'Crostata Noci e Fichi','V','',6.80,1,0,8),
(7,'Pecan Pie','V','',6.80,1,0,9),
(7,'White Chocolate Honeycomb Cheesecake','V','',6.80,1,0,10),
(7,'Cheesecake Panna Cotta e Lamponi','V','',6.80,1,0,11),
(7,'Pastries','V','',4.20,1,0,12);

INSERT INTO categories (id,name,sort_order) VALUES (8,'Cold Drinks',8);
INSERT INTO menu_items (category_id,name,variant,description,price,is_available,is_popular,sort_order) VALUES
(8,'Iced Coffee','','',4.90,1,1,1),
(8,'Iced Tea','Peach or lemon','',3.80,1,0,2),
(8,'San Bitter','','',3.50,1,0,3),
(8,'Crodino','','',3.50,1,0,4),
(8,'Chinotto','','',3.80,1,0,5),
(8,'San Pellegrino','Soft drinks, cans','',3.50,1,0,6),
(8,'Santal Italian Juice','Peach','',3.50,1,0,7),
(8,'Acqua Panna','','',3.50,1,0,8),
(8,'San Pellegrino Water','','',3.50,1,0,9),
(8,'Coca-Cola','','',3.00,1,1,10),
(8,'Coke Zero','','',3.00,1,0,11);

INSERT INTO categories (id,name,sort_order) VALUES (9,'Cocktails',9);
INSERT INTO menu_items (category_id,name,variant,description,price,is_available,is_popular,sort_order) VALUES
(9,'Espresso Martini','','Made with Bar Italia award-winning coffee',13.00,1,1,1),
(9,'Negroni','','',13.00,1,1,2),
(9,'Aperol Spritz','','',13.00,1,1,3),
(9,'Negroni Sbagliato','','',13.00,1,0,4),
(9,'Americano','','',13.00,1,0,5),
(9,'Garibaldi','','',13.00,1,0,6),
(9,'Limoncello Spritz','','',13.00,1,0,7);

INSERT INTO categories (id,name,sort_order) VALUES (10,'Vino',10);
INSERT INTO menu_items (category_id,name,variant,description,price,is_available,is_popular,sort_order) VALUES
(10,'Rosso della Casa','125ml','Rosso',7.50,1,0,1),
(10,'Rosso della Casa','Bottle','Rosso',29.50,1,0,2),
(10,'Merlot','125ml','Rosso',8.00,1,0,3),
(10,'Merlot','Bottle','Rosso',32.00,1,0,4),
(10,'Valpolicella','125ml','Rosso',8.50,1,0,5),
(10,'Valpolicella','Bottle','Rosso',36.00,1,0,6),
(10,'Chianti','125ml','Rosso',11.50,1,0,7),
(10,'Chianti','Bottle','Rosso',48.50,1,0,8),
(10,'Bianco della Casa','125ml','Bianco',7.50,1,0,9),
(10,'Bianco della Casa','Bottle','Bianco',29.50,1,0,10),
(10,'Pinot Grigio','125ml','Bianco',8.00,1,0,11),
(10,'Pinot Grigio','Bottle','Bianco',31.00,1,0,12),
(10,'Chardonnay','125ml','Bianco',9.00,1,0,13),
(10,'Chardonnay','Bottle','Bianco',35.00,1,0,14),
(10,'Sauvignon','125ml','Bianco',8.50,1,0,15),
(10,'Sauvignon','Bottle','Bianco',37.00,1,0,16),
(10,'Rosato della Casa','125ml','Rosato',7.50,1,0,17),
(10,'Rosato della Casa','Bottle','Rosato',30.00,1,0,18);

INSERT INTO categories (id,name,sort_order) VALUES (11,'Bollicine',11);
INSERT INTO menu_items (category_id,name,variant,description,price,is_available,is_popular,sort_order) VALUES
(11,'Prosecco','125ml','',9.50,1,1,1),
(11,'Prosecco','Bottle','',44.00,1,0,2),
(11,'Prosecco Rosé','Bottle','',52.00,1,0,3),
(11,'Laurent-Perrier Brut','Bottle','',95.00,1,0,4),
(11,'Laurent-Perrier Rosé','Bottle','',175.00,1,0,5);

INSERT INTO categories (id,name,sort_order) VALUES (12,'Birra',12);
INSERT INTO menu_items (category_id,name,variant,description,price,is_available,is_popular,sort_order) VALUES
(12,'Nastro Azzurro','','',7.00,1,0,1),
(12,'Moretti','','',7.00,1,1,2),
(12,'Menabrea','','',7.00,1,0,3),
(12,'Peroni 0.0%','','',5.50,1,0,4);

INSERT INTO categories (id,name,sort_order) VALUES (13,'Aperitivi',13);
INSERT INTO menu_items (category_id,name,variant,description,price,is_available,is_popular,sort_order) VALUES
(13,'Aperol','25ml','',7.00,1,0,1),
(13,'Campari','25ml','',7.00,1,0,2),
(13,'Martini Bianco','25ml','',7.00,1,0,3),
(13,'Martini Rosso','25ml','',7.00,1,0,4),
(13,'Martini Extra Dry','25ml','',7.00,1,0,5),
(13,'Punt e Mes','25ml','',7.00,1,0,6);

INSERT INTO categories (id,name,sort_order) VALUES (14,'Spirits',14);
INSERT INTO menu_items (category_id,name,variant,description,price,is_available,is_popular,sort_order) VALUES
(14,'Gordon''s Gin','25ml','',7.00,1,0,1),
(14,'Absolut Vodka','25ml','',7.00,1,0,2),
(14,'Jack Daniel''s','25ml','',7.00,1,0,3),
(14,'Bacardi','25ml','',7.00,1,0,4),
(14,'Mixers','','',1.50,1,0,5);

INSERT INTO categories (id,name,sort_order) VALUES (15,'Amari e Liquori',15);
INSERT INTO menu_items (category_id,name,variant,description,price,is_available,is_popular,sort_order) VALUES
(15,'Disaronno','25ml','',7.00,1,0,1),
(15,'Sambuca','25ml','',7.00,1,0,2),
(15,'Averna','25ml','',7.00,1,0,3),
(15,'Cynar','25ml','',7.00,1,0,4),
(15,'Fernet-Branca','25ml','',7.00,1,0,5),
(15,'Frangelico','25ml','',7.00,1,0,6),
(15,'Galliano','25ml','',7.00,1,0,7),
(15,'Limoncello','25ml','',7.00,1,0,8),
(15,'Montenegro','25ml','',7.00,1,0,9),
(15,'Ramazzotti','25ml','',7.00,1,0,10),
(15,'Strega','25ml','',7.00,1,0,11),
(15,'Baileys','25ml','',7.00,1,0,12),
(15,'Amaro del Capo','25ml','',7.00,1,0,13),
(15,'House Grappa','25ml','',8.00,1,0,14),
(15,'Vecchia Romagna','25ml','',8.00,1,0,15),
(15,'Grappa Moscato','25ml','',9.50,1,0,16);

