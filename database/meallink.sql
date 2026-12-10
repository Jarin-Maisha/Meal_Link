-- MealLink MySQL Database Schema & Sample Data
-- Compatible with XAMPP (MySQL / MariaDB)

CREATE DATABASE IF NOT EXISTS `meallink`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `meallink`;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `feedback`;
DROP TABLE IF EXISTS `customer_preferences`;
DROP TABLE IF EXISTS `consumption_logs`;
DROP TABLE IF EXISTS `payments`;
DROP TABLE IF EXISTS `budgets`;
DROP TABLE IF EXISTS `meal_bookings`;
DROP TABLE IF EXISTS `customer_subscriptions`;
DROP TABLE IF EXISTS `menus`;
DROP TABLE IF EXISTS `meal_plans`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `restaurants`;

SET FOREIGN_KEY_CHECKS = 1;

-- -----------------------------------------------------
-- Table: restaurants
-- -----------------------------------------------------
CREATE TABLE `restaurants` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `cuisine_type` VARCHAR(80) NOT NULL,
  `description` TEXT NULL,
  `address` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(30) NULL,
  `rating` DECIMAL(3,2) NOT NULL DEFAULT 4.50,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table: users
-- -----------------------------------------------------
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(120) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('customer', 'restaurant', 'staff') NOT NULL DEFAULT 'customer',
  `phone` VARCHAR(30) NULL,
  `address` VARCHAR(255) NULL,
  `restaurant_id` INT UNSIGNED NULL,
  `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role` (`role`),
  KEY `idx_users_restaurant` (`restaurant_id`),
  CONSTRAINT `fk_users_restaurant`
    FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table: meal_plans
-- -----------------------------------------------------
CREATE TABLE `meal_plans` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `restaurant_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(120) NOT NULL,
  `description` TEXT NULL,
  `plan_type` ENUM('daily', 'weekly', 'monthly') NOT NULL DEFAULT 'weekly',
  `meals_per_day` TINYINT UNSIGNED NOT NULL DEFAULT 2,
  `duration_days` SMALLINT UNSIGNED NOT NULL DEFAULT 7,
  `price` DECIMAL(10,2) NOT NULL,
  `dietary_tag` VARCHAR(80) NOT NULL DEFAULT 'Balanced',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_meal_plans_restaurant` (`restaurant_id`),
  CONSTRAINT `fk_meal_plans_restaurant`
    FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table: menus
-- -----------------------------------------------------
CREATE TABLE `menus` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `restaurant_id` INT UNSIGNED NOT NULL,
  `item_name` VARCHAR(120) NOT NULL,
  `meal_slot` ENUM('breakfast', 'lunch', 'dinner', 'snack') NOT NULL DEFAULT 'lunch',
  `description` TEXT NULL,
  `calories` SMALLINT UNSIGNED NOT NULL DEFAULT 500,
  `price` DECIMAL(8,2) NOT NULL,
  `dietary_tags` VARCHAR(150) NOT NULL DEFAULT 'Balanced',
  `allergens` VARCHAR(150) NOT NULL DEFAULT 'None',
  `available_day` ENUM('all', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday') NOT NULL DEFAULT 'all',
  `is_available` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_menus_restaurant` (`restaurant_id`),
  KEY `idx_menus_slot` (`meal_slot`),
  CONSTRAINT `fk_menus_restaurant`
    FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table: customer_subscriptions
-- -----------------------------------------------------
CREATE TABLE `customer_subscriptions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `customer_id` INT UNSIGNED NOT NULL,
  `meal_plan_id` INT UNSIGNED NOT NULL,
  `start_date` DATE NOT NULL,
  `end_date` DATE NOT NULL,
  `total_amount` DECIMAL(10,2) NOT NULL,
  `status` ENUM('active', 'paused', 'completed', 'cancelled') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_subs_customer` (`customer_id`),
  KEY `idx_subs_plan` (`meal_plan_id`),
  CONSTRAINT `fk_subs_customer`
    FOREIGN KEY (`customer_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_subs_plan`
    FOREIGN KEY (`meal_plan_id`) REFERENCES `meal_plans` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table: meal_bookings
-- -----------------------------------------------------
CREATE TABLE `meal_bookings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `customer_id` INT UNSIGNED NOT NULL,
  `restaurant_id` INT UNSIGNED NOT NULL,
  `menu_id` INT UNSIGNED NOT NULL,
  `subscription_id` INT UNSIGNED NULL,
  `booking_date` DATE NOT NULL,
  `meal_slot` ENUM('breakfast', 'lunch', 'dinner', 'snack') NOT NULL DEFAULT 'lunch',
  `quantity` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `unit_price` DECIMAL(8,2) NOT NULL,
  `total_price` DECIMAL(10,2) NOT NULL,
  `special_instructions` VARCHAR(255) NULL,
  `booking_status` ENUM('pending', 'confirmed', 'preparing', 'ready', 'out_for_delivery', 'delivered', 'consumed', 'cancelled') NOT NULL DEFAULT 'pending',
  `assigned_staff_id` INT UNSIGNED NULL,
  `confirmed_at` DATETIME NULL,
  `prepared_at` DATETIME NULL,
  `delivered_at` DATETIME NULL,
  `consumed_at` DATETIME NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_bookings_customer_date` (`customer_id`, `booking_date`),
  KEY `idx_bookings_restaurant_date` (`restaurant_id`, `booking_date`),
  KEY `idx_bookings_status` (`booking_status`),
  KEY `idx_bookings_staff` (`assigned_staff_id`),
  CONSTRAINT `fk_bookings_customer`
    FOREIGN KEY (`customer_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_bookings_restaurant`
    FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_bookings_menu`
    FOREIGN KEY (`menu_id`) REFERENCES `menus` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_bookings_subscription`
    FOREIGN KEY (`subscription_id`) REFERENCES `customer_subscriptions` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_bookings_staff`
    FOREIGN KEY (`assigned_staff_id`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table: budgets
-- -----------------------------------------------------
CREATE TABLE `budgets` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `customer_id` INT UNSIGNED NOT NULL,
  `budget_month` CHAR(7) NOT NULL,
  `monthly_limit` DECIMAL(10,2) NOT NULL DEFAULT 300.00,
  `alert_threshold_pct` TINYINT UNSIGNED NOT NULL DEFAULT 80,
  `notes` VARCHAR(255) NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_budgets_customer_month` (`customer_id`, `budget_month`),
  CONSTRAINT `fk_budgets_customer`
    FOREIGN KEY (`customer_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table: payments
-- -----------------------------------------------------
CREATE TABLE `payments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `customer_id` INT UNSIGNED NOT NULL,
  `subscription_id` INT UNSIGNED NULL,
  `booking_id` INT UNSIGNED NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `payment_method` ENUM('card', 'mobile_wallet', 'bank_transfer', 'cash_on_delivery') NOT NULL DEFAULT 'card',
  `transaction_ref` VARCHAR(64) NOT NULL,
  `payment_status` ENUM('paid', 'pending', 'refunded', 'failed') NOT NULL DEFAULT 'paid',
  `paid_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `notes` VARCHAR(255) NULL,
  PRIMARY KEY (`id`),
  KEY `idx_payments_customer` (`customer_id`),
  KEY `idx_payments_booking` (`booking_id`),
  CONSTRAINT `fk_payments_customer`
    FOREIGN KEY (`customer_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_payments_subscription`
    FOREIGN KEY (`subscription_id`) REFERENCES `customer_subscriptions` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_payments_booking`
    FOREIGN KEY (`booking_id`) REFERENCES `meal_bookings` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table: consumption_logs
-- -----------------------------------------------------
CREATE TABLE `consumption_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `customer_id` INT UNSIGNED NOT NULL,
  `booking_id` INT UNSIGNED NULL,
  `consumed_date` DATE NOT NULL,
  `meal_slot` ENUM('breakfast', 'lunch', 'dinner', 'snack') NOT NULL DEFAULT 'lunch',
  `meal_name` VARCHAR(120) NOT NULL,
  `calories` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `portion_consumed` ENUM('full', 'three_quarters', 'half', 'skipped') NOT NULL DEFAULT 'full',
  `notes` VARCHAR(255) NULL,
  `logged_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_consumption_customer_date` (`customer_id`, `consumed_date`),
  CONSTRAINT `fk_consumption_customer`
    FOREIGN KEY (`customer_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_consumption_booking`
    FOREIGN KEY (`booking_id`) REFERENCES `meal_bookings` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table: customer_preferences
-- -----------------------------------------------------
CREATE TABLE `customer_preferences` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `customer_id` INT UNSIGNED NOT NULL,
  `dietary_preference` ENUM('none', 'vegetarian', 'vegan', 'halal', 'keto', 'high_protein', 'low_carb') NOT NULL DEFAULT 'none',
  `allergies` VARCHAR(255) NOT NULL DEFAULT '',
  `spice_level` ENUM('mild', 'medium', 'spicy') NOT NULL DEFAULT 'medium',
  `preferred_delivery_window` VARCHAR(60) NOT NULL DEFAULT '12:00 PM - 01:00 PM',
  `avoid_ingredients` VARCHAR(255) NOT NULL DEFAULT '',
  `calorie_target` SMALLINT UNSIGNED NOT NULL DEFAULT 2000,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_preferences_customer` (`customer_id`),
  CONSTRAINT `fk_preferences_customer`
    FOREIGN KEY (`customer_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table: feedback
-- -----------------------------------------------------
CREATE TABLE `feedback` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `customer_id` INT UNSIGNED NOT NULL,
  `restaurant_id` INT UNSIGNED NOT NULL,
  `booking_id` INT UNSIGNED NULL,
  `rating` TINYINT UNSIGNED NOT NULL,
  `category` ENUM('food_quality', 'delivery', 'packaging', 'value', 'service') NOT NULL DEFAULT 'food_quality',
  `comment` TEXT NOT NULL,
  `restaurant_reply` TEXT NULL,
  `status` ENUM('open', 'reviewed', 'resolved') NOT NULL DEFAULT 'open',
  `replied_at` DATETIME NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_feedback_restaurant` (`restaurant_id`),
  KEY `idx_feedback_customer` (`customer_id`),
  CONSTRAINT `fk_feedback_customer`
    FOREIGN KEY (`customer_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_feedback_restaurant`
    FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_feedback_booking`
    FOREIGN KEY (`booking_id`) REFERENCES `meal_bookings` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- SAMPLE DATA
-- Password for all sample users: password123
-- =====================================================

INSERT INTO `restaurants` (`id`, `name`, `cuisine_type`, `description`, `address`, `phone`, `rating`, `is_active`) VALUES
(1, 'GreenBowl Kitchen', 'Healthy & Fusion', 'Wholesome daily bowls, grilled proteins, and balanced meal prep crafted with fresh seasonal produce.', '42 Meadowbrook Lane, Downtown', '+1-555-0101', 4.80, 1),
(2, 'Saffron & Herb Bistro', 'Mediterranean & Grill', 'Artisanal flatbreads, herb-roasted chicken, and vibrant Mediterranean grain platters.', '118 Market Street, Midtown', '+1-555-0144', 4.65, 1);

INSERT INTO `users` (`id`, `full_name`, `email`, `password_hash`, `role`, `phone`, `address`, `restaurant_id`, `status`) VALUES
(1, 'Amina Rahman', 'amina@meallink.local', '$2y$10$ZwpBS8Om9w5OahRtDTrzWum6Q59Gtvi5/9Codaj/G/jZ5x5Zvedoe', 'customer', '+1-555-0201', '75 Oakridge Ave, Apt 4B', NULL, 'active'),
(2, 'Daniel Brooks', 'daniel@meallink.local', '$2y$10$ZwpBS8Om9w5OahRtDTrzWum6Q59Gtvi5/9Codaj/G/jZ5x5Zvedoe', 'customer', '+1-555-0202', '19 Pine Street, Suite 2', NULL, 'active'),
(3, 'Chef Nadia Karim', 'chef@greenbowl.local', '$2y$10$ZwpBS8Om9w5OahRtDTrzWum6Q59Gtvi5/9Codaj/G/jZ5x5Zvedoe', 'restaurant', '+1-555-0101', '42 Meadowbrook Lane, Downtown', 1, 'active'),
(4, 'Marco Bellini', 'marco@saffronbistro.local', '$2y$10$ZwpBS8Om9w5OahRtDTrzWum6Q59Gtvi5/9Codaj/G/jZ5x5Zvedoe', 'restaurant', '+1-555-0144', '118 Market Street, Midtown', 2, 'active'),
(5, 'Tarek Hasan', 'tarek@meallink.local', '$2y$10$ZwpBS8Om9w5OahRtDTrzWum6Q59Gtvi5/9Codaj/G/jZ5x5Zvedoe', 'staff', '+1-555-0301', 'GreenBowl Kitchen Hub', 1, 'active'),
(6, 'Sofia Chen', 'sofia@meallink.local', '$2y$10$ZwpBS8Om9w5OahRtDTrzWum6Q59Gtvi5/9Codaj/G/jZ5x5Zvedoe', 'staff', '+1-555-0302', 'GreenBowl Kitchen Hub', 1, 'active');

INSERT INTO `meal_plans` (`id`, `restaurant_id`, `title`, `description`, `plan_type`, `meals_per_day`, `duration_days`, `price`, `dietary_tag`, `is_active`) VALUES
(1, 1, 'Weekday Balance Plan', 'Two chef-curated nutritious meals per day (Lunch & Dinner) for busy professionals.', 'weekly', 2, 7, 89.00, 'Balanced', 1),
(2, 1, 'High-Protein Fitness Pack', 'Three protein-rich meals per day designed for active lifestyles and strength recovery.', 'monthly', 3, 30, 320.00, 'High Protein', 1),
(3, 1, 'Fresh Start Day Pass', 'Single-day full breakfast, lunch, and dinner bundle with fresh cold-pressed pairing.', 'daily', 3, 1, 24.50, 'Whole Food', 1),
(4, 2, 'Mediterranean Lite Weekly', 'Heart-healthy olive oil, grilled fish, quinoa, and roasted veggies for 7 days.', 'weekly', 2, 7, 94.00, 'Mediterranean', 1);

INSERT INTO `menus` (`id`, `restaurant_id`, `item_name`, `meal_slot`, `description`, `calories`, `price`, `dietary_tags`, `allergens`, `available_day`, `is_available`) VALUES
(1, 1, 'Avocado Egg Brioche & Greens', 'breakfast', 'Soft scrambled eggs, smashed avocado, microgreens on toasted brioche.', 430, 8.50, 'Vegetarian, Balanced', 'Eggs, Gluten, Dairy', 'all', 1),
(2, 1, 'Herb Grilled Chicken Quinoa Bowl', 'lunch', 'Citrus-marinated chicken breast over tri-color quinoa, roasted sweet potato, and tahini drizzle.', 560, 12.50, 'High Protein, Halal, Gluten-Free', 'Sesame', 'all', 1),
(3, 1, 'Sesame Teriyaki Salmon Bento', 'dinner', 'Pan-seared salmon fillet with steamed jasmine rice, edamame, and sesame ginger glaze.', 620, 14.90, 'High Protein, Dairy-Free', 'Fish, Soy, Sesame', 'all', 1),
(4, 1, 'Roasted Chickpea & Kale Power Salad', 'lunch', 'Crispy spiced chickpeas, massaged baby kale, quinoa, and lemon herb vinaigrette.', 450, 10.50, 'Vegan, Gluten-Free', 'None', 'all', 1),
(5, 1, 'Greek Yogurt Berry Parfait', 'snack', 'Low-fat Greek yogurt layered with honey granola, chia seeds, and seasonal berries.', 280, 5.75, 'Vegetarian', 'Dairy, Tree Nuts', 'all', 1),
(6, 2, 'Shakshuka & Herb Flatbread', 'breakfast', 'Poached eggs simmered in spiced tomato-pepper ragout served with warm zaatar pita.', 470, 9.25, 'Vegetarian, Halal', 'Eggs, Gluten', 'all', 1),
(7, 2, 'Lemon Oregano Chicken Souvlaki', 'lunch', 'Grilled chicken skewers, saffron rice pilaf, cucumber tzatziki, and cherry tomato salad.', 590, 13.25, 'Halal, High Protein', 'Dairy', 'all', 1),
(8, 2, 'Harissa Baked Cod & Couscous', 'dinner', 'Flaky white cod baked with mild harissa herbs, pearl couscous, and charred zucchini.', 540, 15.00, 'Mediterranean', 'Fish, Gluten', 'all', 1);

INSERT INTO `customer_subscriptions` (`id`, `customer_id`, `meal_plan_id`, `start_date`, `end_date`, `total_amount`, `status`) VALUES
(1, 1, 1, DATE_SUB(CURDATE(), INTERVAL 3 DAY), DATE_ADD(CURDATE(), INTERVAL 4 DAY), 89.00, 'active'),
(2, 2, 4, DATE_SUB(CURDATE(), INTERVAL 2 DAY), DATE_ADD(CURDATE(), INTERVAL 5 DAY), 94.00, 'active');

INSERT INTO `meal_bookings`
(`id`, `customer_id`, `restaurant_id`, `menu_id`, `subscription_id`, `booking_date`, `meal_slot`, `quantity`, `unit_price`, `total_price`, `special_instructions`, `booking_status`, `assigned_staff_id`, `confirmed_at`, `prepared_at`, `delivered_at`, `consumed_at`) VALUES
(1, 1, 1, 2, 1, DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'lunch', 1, 12.50, 12.50, 'Extra lemon wedge please', 'consumed', 5, DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_SUB(NOW(), INTERVAL 2 DAY)),
(2, 1, 1, 3, 1, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'dinner', 1, 14.90, 14.90, 'Light sauce on the side', 'delivered', 5, DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_SUB(NOW(), INTERVAL 1 DAY), NULL),
(3, 1, 1, 1, NULL, CURDATE(), 'breakfast', 1, 8.50, 8.50, 'No chili flakes', 'ready', 5, NOW(), NOW(), NULL, NULL),
(4, 1, 1, 2, 1, CURDATE(), 'lunch', 1, 12.50, 12.50, 'Ring apartment bell 4B', 'preparing', 6, NOW(), NULL, NULL, NULL),
(5, 1, 1, 3, 1, CURDATE(), 'dinner', 1, 14.90, 14.90, 'Leave at lobby desk if unavailable', 'confirmed', NULL, NOW(), NULL, NULL, NULL),
(6, 1, 2, 7, NULL, DATE_ADD(CURDATE(), INTERVAL 1 DAY), 'lunch', 1, 13.25, 13.25, 'Extra tzatziki', 'pending', NULL, NULL, NULL, NULL, NULL),
(7, 1, 1, 4, 1, DATE_ADD(CURDATE(), INTERVAL 2 DAY), 'lunch', 1, 10.50, 10.50, NULL, 'confirmed', NULL, NOW(), NULL, NULL, NULL),
(8, 2, 1, 4, NULL, CURDATE(), 'lunch', 1, 10.50, 10.50, 'No croutons', 'out_for_delivery', 6, NOW(), NOW(), NULL, NULL),
(9, 2, 2, 8, 2, CURDATE(), 'dinner', 1, 15.00, 15.00, NULL, 'pending', NULL, NULL, NULL, NULL, NULL);

INSERT INTO `budgets` (`id`, `customer_id`, `budget_month`, `monthly_limit`, `alert_threshold_pct`, `notes`) VALUES
(1, 1, DATE_FORMAT(CURDATE(), '%Y-%m'), 280.00, 80, 'Keep weekday lunches under $15 and track monthly subscription spend.'),
(2, 2, DATE_FORMAT(CURDATE(), '%Y-%m'), 220.00, 75, 'Focus on healthy dinner bowls.');

INSERT INTO `payments` (`id`, `customer_id`, `subscription_id`, `booking_id`, `amount`, `payment_method`, `transaction_ref`, `payment_status`, `paid_at`, `notes`) VALUES
(1, 1, 1, NULL, 89.00, 'card', 'TXN-ML-2026001', 'paid', DATE_SUB(NOW(), INTERVAL 3 DAY), 'Weekday Balance Plan subscription'),
(2, 1, NULL, 3, 8.50, 'mobile_wallet', 'TXN-ML-2026002', 'paid', NOW(), 'Single breakfast add-on'),
(3, 1, NULL, 6, 13.25, 'card', 'TXN-ML-2026003', 'pending', NOW(), 'Scheduled tomorrow lunch'),
(4, 2, 2, NULL, 94.00, 'bank_transfer', 'TXN-ML-2026004', 'paid', DATE_SUB(NOW(), INTERVAL 2 DAY), 'Mediterranean Lite Weekly subscription');

INSERT INTO `consumption_logs` (`id`, `customer_id`, `booking_id`, `consumed_date`, `meal_slot`, `meal_name`, `calories`, `portion_consumed`, `notes`) VALUES
(1, 1, 1, DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'lunch', 'Herb Grilled Chicken Quinoa Bowl', 560, 'full', 'Very fresh and filling.'),
(2, 1, NULL, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'breakfast', 'Oatmeal & Banana Bowl', 360, 'full', 'Home breakfast before work.'),
(3, 1, 2, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'dinner', 'Sesame Teriyaki Salmon Bento', 620, 'three_quarters', 'Saved remaining rice for next day.');

INSERT INTO `customer_preferences` (`id`, `customer_id`, `dietary_preference`, `allergies`, `spice_level`, `preferred_delivery_window`, `avoid_ingredients`, `calorie_target`) VALUES
(1, 1, 'halal', 'Peanuts', 'medium', '12:00 PM - 01:00 PM', 'Pork, Shellfish', 1950),
(2, 2, 'high_protein', 'None', 'spicy', '06:30 PM - 07:30 PM', 'Refined Sugar', 2300);

INSERT INTO `feedback` (`id`, `customer_id`, `restaurant_id`, `booking_id`, `rating`, `category`, `comment`, `restaurant_reply`, `status`, `replied_at`) VALUES
(1, 1, 1, 1, 5, 'food_quality', 'The quinoa chicken bowl arrived warm and the tahini dressing was delicious!', 'Thank you Amina! We are glad you enjoyed the tahini dressing.', 'resolved', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(2, 1, 1, 2, 4, 'packaging', 'Salmon bento tasted great, though the soy cup lid was slightly loose.', NULL, 'open', NULL),
(3, 2, 2, NULL, 5, 'delivery', 'Super punctual delivery and great portion sizes.', 'Thanks Daniel! Appreciate your support.', 'reviewed', DATE_SUB(NOW(), INTERVAL 1 DAY));
