-- seed_food_and_user.sql
-- Run this in phpMyAdmin (select database `DB`) or via MySQL CLI to add sample menu items and a sample user

CREATE DATABASE IF NOT EXISTS `DB`;
USE `DB`;

-- Ensure tables exist (safe idempotent statements)
CREATE TABLE IF NOT EXISTS `food_menu` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100),
  `price` DECIMAL(10,2),
  `description` TEXT,
  `category` VARCHAR(50)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `full_name` VARCHAR(100),
  `mobile` VARCHAR(20),
  `email` VARCHAR(100) UNIQUE,
  `password` VARCHAR(255),
  `role` ENUM('user','admin') DEFAULT 'user',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert sample food items (INSERT IGNORE to avoid duplicates)
INSERT IGNORE INTO `food_menu` (`name`, `price`, `description`, `category`) VALUES
('Pizza Margherita', 12.99, 'Classic pizza with tomato sauce, mozzarella, and basil', 'Main Course'),
('Cheeseburger', 9.50, 'Beef burger with cheese, lettuce and tomato', 'Main Course'),
('Caesar Salad', 7.00, 'Romaine lettuce, croutons and Caesar dressing', 'Appetizer'),
('French Fries', 3.50, 'Crispy golden fries', 'Appetizer'),
('Pasta Carbonara', 11.50, 'Creamy pasta with bacon and parmesan', 'Main Course'),
('Chocolate Brownie', 4.50, 'Warm brownie with chocolate sauce', 'Dessert'),
('Vanilla Ice Cream', 3.00, 'Vanilla ice cream scoop', 'Dessert'),
('Espresso', 2.50, 'Freshly brewed espresso', 'Beverage'),
('Coffee', 2.99, 'Freshly brewed coffee', 'Beverage');

-- Insert a sample user if none exists (email used by setup.php)
-- If you need a sample user for testing (so you can log in and place orders),
-- generate a password hash in PHP and then run an INSERT similar to the example below
-- Example (generate hash in a PHP file or tinker):
-- <?php echo password_hash('user123', PASSWORD_DEFAULT); ?>
-- Then run (replace <HASH> with the generated value):
-- INSERT INTO `users` (`full_name`,`mobile`,`email`,`password`,`role`) VALUES
-- ('Naol Test','0912345678','naol@test.com','<HASH>','user');

-- End of seed file