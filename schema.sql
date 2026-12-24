-- Beauty Cosmetics Shop - MySQL schema and starter product data
-- Import this file in phpMyAdmin or run it with the MySQL command line.
CREATE DATABASE IF NOT EXISTS beauty_cosmetics_shop CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE beauty_cosmetics_shop;

CREATE TABLE IF NOT EXISTS products (
  id INT UNSIGNED NOT NULL PRIMARY KEY,
  category VARCHAR(80) NOT NULL,
  brand VARCHAR(120) NOT NULL,
  name VARCHAR(190) NOT NULL,
  price DECIMAL(10,2) NOT NULL,
  discount TINYINT UNSIGNED NOT NULL DEFAULT 0,
  is_featured TINYINT(1) NOT NULL DEFAULT 0,
  image VARCHAR(255) NOT NULL,
  description TEXT NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT chk_products_discount CHECK (discount BETWEEN 0 AND 90)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS customers (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(100) NOT NULL,
  email VARCHAR(190) NOT NULL,
  phone VARCHAR(30) NOT NULL,
  address VARCHAR(255) NOT NULL,
  city VARCHAR(80) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_customers_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS orders (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  order_code VARCHAR(40) NOT NULL UNIQUE,
  customer_id BIGINT UNSIGNED NOT NULL,
  subtotal DECIMAL(10,2) NOT NULL,
  discount_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
  shipping_fee DECIMAL(10,2) NOT NULL DEFAULT 0,
  total_amount DECIMAL(10,2) NOT NULL,
  promo_code VARCHAR(40) NULL,
  payment_method VARCHAR(20) NOT NULL,
  order_status VARCHAR(30) NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_orders_customer FOREIGN KEY (customer_id) REFERENCES customers(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS order_items (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  order_id BIGINT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  product_name VARCHAR(190) NOT NULL,
  quantity INT UNSIGNED NOT NULL,
  unit_price DECIMAL(10,2) NOT NULL,
  line_total DECIMAL(10,2) NOT NULL,
  CONSTRAINT fk_items_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_items_product FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS contact_messages (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  sender_name VARCHAR(80) NOT NULL,
  sender_email VARCHAR(190) NOT NULL,
  message_text TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO products (id, category, brand, name, price, discount, is_featured, image, description) VALUES
(1, 'Makeup', 'Maybelline', 'Lash Sensational Sky High Mascara', 450, 30, 1, 'maybelline-sky-high-mascara.jpg', 'Lightweight, flexible mascara that lengthens and lifts lashes from root to tip. The flex tower brush reaches every lash for a full, fluttery look that lasts all day.'),
(2, 'Makeup', 'L\'Oréal Paris', 'Infallible 32H Fresh Wear Foundation', 620, 25, 0, 'loreal-infallible-foundation.jpg', 'Medium to full coverage liquid foundation with a breathable, natural finish. Long wearing for up to 32 hours and transfer resistant, with SPF 25.'),
(3, 'Makeup', 'Maybelline', 'SuperStay Matte Ink Liquid Lipstick', 330, 20, 1, 'maybelline-matte-ink.jpg', 'Highly pigmented liquid lipstick with a smooth matte finish. Long lasting colour that stays put through meals and drinks.'),
(4, 'Makeup', 'NYX Professional Makeup', 'Ultimate Shadow Palette (16 Shades)', 750, 35, 0, 'nyx-ultimate-shadow-palette.jpg', 'Sixteen richly pigmented shades in matte, shimmer and metallic finishes. Blends easily for both everyday and bold evening looks.'),
(5, 'Makeup', 'Maybelline', 'Fit Me Matte + Poreless Blush', 380, 15, 0, 'maybelline-fit-me-blush.jpg', 'Soft, buildable powder blush that gives a natural flush of colour while keeping skin looking smooth and matte.'),
(6, 'Skincare', 'The Ordinary', 'Niacinamide 10% + Zinc 1% Serum (30 ml)', 450, 25, 1, 'the-ordinary-niacinamide.jpg', 'Water-based serum that helps reduce the look of blemishes and congestion and balance visible oil. Suitable for oily and combination skin.'),
(7, 'Skincare', 'CeraVe', 'Moisturizing Cream (454 g)', 850, 30, 0, 'cerave-moisturizing-cream.jpg', 'Rich, non-greasy cream with three essential ceramides and hyaluronic acid. Hydrates for 24 hours; for dry to very dry skin on face and body.'),
(8, 'Skincare', 'La Roche-Posay', 'Anthelios UVMune 400 Invisible Fluid SPF 50+ (50 ml)', 1100, 20, 1, 'lrp-anthelios-spf50.jpg', 'Ultra-light invisible sunscreen fluid with very high UVA and UVB protection. Fast absorbing, no white cast, and suitable for sensitive skin.'),
(9, 'Skincare', 'CeraVe', 'Foaming Facial Cleanser (236 ml)', 700, 25, 0, 'cerave-foaming-cleanser.jpg', 'Gel-to-foam cleanser with niacinamide and ceramides that removes oil and dirt without stripping the skin. For normal to oily skin.'),
(10, 'Skincare', 'Garnier', 'Hydra Bomb Tissue Face Mask', 120, 15, 0, 'garnier-hydra-bomb-mask.jpg', 'Single-use sheet mask soaked in a hydrating serum with hyaluronic acid. Leaves skin fresh, plump and glowing in 15 minutes.'),
(11, 'Fragrance', 'Dior', 'Sauvage Eau de Toilette (100 ml)', 5200, 15, 1, 'dior-sauvage-edt.jpg', 'A fresh and spicy men\'s fragrance built around bergamot and ambroxan. Bold, clean and long lasting.'),
(12, 'Fragrance', 'Lancôme', 'La Vie Est Belle Eau de Parfum (50 ml)', 4200, 20, 0, 'lancome-la-vie-est-belle.jpg', 'A sweet, gourmand women\'s fragrance with iris, patchouli and vanilla notes. Elegant and feminine for day or night.'),
(14, 'Fragrance', 'Bath & Body Works', 'Japanese Cherry Blossom Fine Fragrance Mist (236 ml)', 900, 30, 0, 'bbw-japanese-cherry-blossom.jpg', 'A light, floral body mist with notes of cherry blossom, pear and sandalwood. Fresh and feminine for everyday wear.'),
(15, 'Fragrance', 'Victoria\'s Secret', 'Bare Vanilla Fragrance Mist (250 ml)', 750, 35, 0, 'vs-bare-vanilla-mist.jpg', 'Light, sweet body mist with warm vanilla and soft musk. Perfect for a gentle everyday scent.'),
(21, 'Fragrance', 'Lattafa', 'Yara Eau de Parfum (100 ml)', 1300, 20, 1, 'lattafa-yara.jpg', 'A soft, creamy women\'s fragrance with orchid, tropical fruits and warm vanilla. Sweet, powdery and long lasting.'),
(16, 'Hair Care', 'Pantene', 'Pro-V Repair & Protect Shampoo (400 ml)', 190, 20, 0, 'pantene-repair-shampoo.jpg', 'Cleanses gently while helping repair and protect damaged hair, leaving it smoother and stronger with every wash.'),
(17, 'Hair Care', 'L\'Oréal Paris', 'Elvive Total Repair 5 Conditioner (400 ml)', 260, 15, 0, 'elvive-total-repair-conditioner.jpg', 'Conditioner for damaged hair that targets five signs of damage: dryness, roughness, dullness, split ends and breakage.'),
(18, 'Hair Care', 'Moroccanoil', 'Treatment Original Argan Oil (100 ml)', 2300, 25, 1, 'moroccanoil-treatment.jpg', 'The classic argan oil treatment that nourishes, adds shine and reduces frizz and drying time. Use on damp or dry hair.'),
(19, 'Hair Care', 'Olaplex', 'No. 3 Hair Perfector (100 ml)', 1900, 30, 0, 'olaplex-no3.jpg', 'At-home bond-building treatment that helps repair and strengthen hair damaged by colouring, heat and styling.'),
(20, 'Hair Care', 'TRESemmé', 'Keratin Smooth Heat Protection Spray (200 ml)', 280, 20, 0, 'tresemme-heat-protection.jpg', 'Lightweight spray that protects hair from heat styling up to 230°C while keeping it smooth and shiny.')
ON DUPLICATE KEY UPDATE category=VALUES(category), brand=VALUES(brand), name=VALUES(name), price=VALUES(price), discount=VALUES(discount), is_featured=VALUES(is_featured), image=VALUES(image), description=VALUES(description), is_active=1;
