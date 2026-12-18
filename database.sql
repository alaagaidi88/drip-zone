-- Run in a dedicated store database. Re-importing keeps existing records.

CREATE TABLE IF NOT EXISTS users (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    username   VARCHAR(50)  NOT NULL UNIQUE,
    email      VARCHAR(100) NOT NULL UNIQUE,
    password   VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS products (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100) NOT NULL,
    description TEXT,
    price       DECIMAL(10,2) NOT NULL,
    category    ENUM('oversized','basic','graphic') NOT NULL,
    image_url   VARCHAR(255),
    sizes       JSON,
    stock       INT DEFAULT 50,
    badge       VARCHAR(30),
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS orders (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    user_id          INT NULL,
    order_number     VARCHAR(20) UNIQUE NOT NULL,
    customer_name    VARCHAR(100) NOT NULL,
    customer_phone   VARCHAR(20) NOT NULL,
    customer_address TEXT NOT NULL,
    customer_city    VARCHAR(50) NOT NULL,
    total_amount     DECIMAL(10,2) NOT NULL,
    status           ENUM('pending','confirmed','shipped','delivered') DEFAULT 'pending',
    payment_method   VARCHAR(30) DEFAULT 'cash_on_delivery',
    notes            TEXT,
    created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS order_items (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    order_id     INT NOT NULL,
    product_id   INT NOT NULL,
    product_name VARCHAR(100) NOT NULL,
    size         VARCHAR(10) NOT NULL,
    quantity     INT NOT NULL,
    unit_price   DECIMAL(10,2) NOT NULL,
    subtotal     DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id)   REFERENCES orders(id)   ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO products (id, name, description, price, category, image_url, sizes, stock, badge) VALUES
(1, 'Cloud Nine Oversized',  'Ultra soft 100% cotton oversized fit. The tee that goes with everything, fr.',       29.99, 'oversized', 'https://i.pinimg.com/736x/9a/99/5d/9a995dc1f858e1c072a0fa008f8de768.jpg', '["XS","S","M","L","XL","XXL"]', 45, 'BESTSELLER'),
(2, 'Tokyo Nights Oversized','Washed black oversized tee with subtle texture. Sleepy but make it fashion.',        34.99, 'oversized', 'https://i.pinimg.com/1200x/d8/8e/bd/d88ebd1accab7bde7caf80b2c7334533.jpg', '["S","M","L","XL","XXL"]',      30, 'NEW'),
(3, 'Y2K Baggy Drop',        'Extra-drop shoulder silhouette. Inspired by early 2000s streetwear aesthetics.',    39.99, 'oversized', 'https://i.pinimg.com/736x/ce/d6/ec/ced6ec4d47f3aece8bdf6783fb290154.jpg', '["XS","S","M","L","XL"]',       25, 'HOT'),
(4, 'Essential White Tee',   'Clean. Minimal. Versatile. The one you grab every single morning.',                 19.99, 'basic',     'https://i.pinimg.com/1200x/48/9f/23/489f2362006dc393f4995d45e5e60dcf.jpg', '["XS","S","M","L","XL","XXL"]', 80, NULL),
(5, 'Soft Beige Basic',      'Earthy tone, ultra-soft PIMA cotton blend. Quiet luxury vibes only.',               24.99, 'basic',     'https://i.pinimg.com/736x/4e/4e/54/4e4e541c07a9c7df07280f466ac55970.jpg', '["XS","S","M","L","XL"]',       60, 'TRENDING'),
(6, 'Slate Grey Muscle',     'Fitted muscle tee in heather grey. Gym-to-street effortlessly.',                    22.99, 'basic',     'https://i.pinimg.com/1200x/7e/46/c8/7e46c86f536ac4200af25f7f911569ba.jpg', '["S","M","L","XL","XXL"]',      40, NULL),
(7, 'Glitch Art Tee',        'Full-chest glitch art print. Weird internet energy, maximum drip.',                 44.99, 'graphic',   'https://i.pinimg.com/736x/09/e9/7a/09e97addfc70f48e100088c0c80f65cf.jpg', '["XS","S","M","L","XL"]',       20, 'LIMITED'),
(8, 'Retro Flame Print',     '90s-inspired flame border print on washed black. No-skip wardrobe piece.',          39.99, 'graphic',   'https://i.pinimg.com/1200x/20/d2/de/20d2de2ad51a999556c223e0c05c09fb.jpg', '["S","M","L","XL","XXL"]',      35, 'HOT'),
(9, 'Pixel Smiley Drop',     'Oversized pixel smiley face graphic. Good vibes only. Period.',                     42.99, 'graphic',   'https://i.pinimg.com/736x/fc/c6/f9/fcc6f9da7adee8439916010fcdc45741.jpg', '["XS","S","M","L","XL","XXL"]', 28, 'NEW')
ON DUPLICATE KEY UPDATE id = id;
