SET NAMES utf8mb4;
-- Smart Restaurant - InfinityFree schema import
-- Database already created in control panel. Do NOT run CREATE DATABASE / USE here.

-- ── MENU ITEMS ──────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS menu_items (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(100) NOT NULL,
  description VARCHAR(255),
  price       DECIMAL(10,2) NOT NULL,
  category    ENUM('Starters','Main Course','Drinks','Desserts') NOT NULL DEFAULT 'Main Course',
  emoji       VARCHAR(10) DEFAULT '🍽',
  is_available TINYINT(1) DEFAULT 1,
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── ORDERS ──────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS orders (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  order_code   VARCHAR(20) NOT NULL UNIQUE,
  table_no     INT NOT NULL,
  cust_name    VARCHAR(100) NOT NULL,
  cust_phone   VARCHAR(15) NOT NULL,
  subtotal     DECIMAL(10,2) DEFAULT 0,
  tax          DECIMAL(10,2) DEFAULT 0,
  total        DECIMAL(10,2) DEFAULT 0,
  status       ENUM('Pending','Accepted','Preparing','Ready','Completed','Cancelled') DEFAULT 'Pending',
  payment_method ENUM('COD','UPI') DEFAULT 'COD',
  payment_status ENUM('Pending','Paid') DEFAULT 'Pending',
  created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── ORDER ITEMS ──────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS order_items (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  order_id    INT NOT NULL,
  menu_item_id INT NOT NULL,
  item_name   VARCHAR(100) NOT NULL,
  qty         INT NOT NULL DEFAULT 1,
  unit_price  DECIMAL(10,2) NOT NULL,
  subtotal    DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  FOREIGN KEY (menu_item_id) REFERENCES menu_items(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── FEEDBACK ────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS feedback (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  order_id    INT NOT NULL,
  rating      TINYINT NOT NULL CHECK (rating BETWEEN 1 AND 5),
  comment     TEXT,
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── ADMIN USERS ──────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS admin_users (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  username    VARCHAR(50) NOT NULL UNIQUE,
  password    VARCHAR(255) NOT NULL,
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── SEED: Default admin (password: admin123) ─────────────────
INSERT IGNORE INTO admin_users (username, password)
VALUES ('admin', '$2y$10$FgCCwqgnK4yZpV4iA81eK.CivfC2w.g.VN1io4NcXzSnJNKDlC9.6');

-- ── SEED: Menu Items ─────────────────────────────────────────
INSERT IGNORE INTO menu_items (id, name, description, price, category, emoji) VALUES
(1,  'Spring Rolls',    'Crispy veggie rolls with dipping sauce',    80,  'Starters',    '🥚'),
(2,  'Paneer Tikka',    'Tandoor-grilled cottage cheese cubes',      150, 'Starters',    '🧀'),
(3,  'Soup of the Day', 'Chef\'s special seasonal soup',             90,  'Starters',    '🍲'),
(4,  'Pizza',           'Wood-fired, crispy thin crust',             250, 'Main Course', '🍕'),
(5,  'Burger',          'Juicy beef patty, fresh bun',               120, 'Main Course', '🍔'),
(6,  'Pasta',           'Al dente with rich tomato sauce',           180, 'Main Course', '🍝'),
(7,  'Noodles',         'Stir-fried with fresh veggies',             150, 'Main Course', '🍜'),
(8,  'Sandwich',        'Grilled with melted cheese',                100, 'Main Course', '🥪'),
(9,  'Cold Coffee',     'Blended with ice cream',                    80,  'Drinks',      '☕'),
(10, 'Mango Shake',     'Fresh Alphonso mangoes',                    90,  'Drinks',      '🥭'),
(11, 'Lemonade',        'Fresh squeezed with mint',                  60,  'Drinks',      '🍋'),
(12, 'Gulab Jamun',     'Soft milk solids in sugar syrup',           70,  'Desserts',    '🍮'),
(13, 'Ice Cream',       'Two scoops of your choice',                 90,  'Desserts',    '🍦'),
(14, 'Brownie',         'Warm chocolate brownie with ice cream',     120, 'Desserts',    '🍫');
