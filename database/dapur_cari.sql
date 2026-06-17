SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

-- Drop tables if they exist to start fresh
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `recipe_tags`;
DROP TABLE IF EXISTS `favorites`;
DROP TABLE IF EXISTS `ratings`;
DROP TABLE IF EXISTS `steps`;
DROP TABLE IF EXISTS `recipe_steps`;
DROP TABLE IF EXISTS `ingredients`;
DROP TABLE IF EXISTS `recipe_ingredients`;
DROP TABLE IF EXISTS `recipe_categories`;
DROP TABLE IF EXISTS `recipes`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- --------------------------------------------------------

CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `avatar` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `users` (`id`, `name`, `email`, `password`, `avatar`, `created_at`) VALUES
(1, 'Demo User', 'demo@dapur.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', NULL, '2026-05-11 10:00:00');
-- password is 'demo123' generated with password_hash

-- --------------------------------------------------------

CREATE TABLE `categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `slug` varchar(100) NOT NULL,
  `icon` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `categories` (`id`, `name`, `slug`, `icon`) VALUES
(1, 'Sarapan', 'sarapan', 'free_breakfast'),
(2, 'Makan Siang', 'makan-siang', 'restaurant'),
(3, 'Makan Malam', 'makan-malam', 'dinner_dining');

-- --------------------------------------------------------

CREATE TABLE `recipes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `category` varchar(100) NOT NULL,
  `difficulty` enum('Mudah','Sedang','Sulit') NOT NULL DEFAULT 'Sedang',
  `prep_time` int(11) NOT NULL DEFAULT 0,
  `cook_time` int(11) NOT NULL DEFAULT 0,
  `servings` int(11) NOT NULL DEFAULT 1,
  `calories` int(11) DEFAULT NULL,
  `protein` int(11) DEFAULT NULL,
  `carbs` int(11) DEFAULT NULL,
  `fat` int(11) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `author_id` int(11) NOT NULL,
  `rating_avg` decimal(3,1) NOT NULL DEFAULT 0.0,
  `rating_count` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`),
  KEY `author_id` (`author_id`),
  KEY `category` (`category`),
  CONSTRAINT `recipes_ibfk_1` FOREIGN KEY (`author_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Generate 10 dummy recipes
INSERT INTO `recipes` (`id`, `title`, `slug`, `description`, `category`, `difficulty`, `prep_time`, `cook_time`, `servings`, `calories`, `protein`, `carbs`, `fat`, `image`, `author_id`, `rating_avg`, `rating_count`, `created_at`) VALUES
(1, 'Ayam Bakar Taliwang', 'ayam-bakar-taliwang', 'Ayam bakar khas Lombok dengan bumbu pedas manis yang meresap sempurna.', 'Makan Siang', 'Sedang', 20, 45, 4, 350, 25, 10, 20, 'https://lh3.googleusercontent.com/aida-public/AB6AXuDQm09g4wH-4r2jR6_lT1Q-h0_G8h1oR5w3R1z9q2l8f4Y2o1s5r6R6x9y1R1w9_h4r1o6y2R6y2R5y1Q', 1, 4.8, 120, '2026-05-10 10:00:00'),
(2, 'Nasi Goreng Kampung', 'nasi-goreng-kampung', 'Nasi goreng sederhana dengan bumbu terasi yang wangi dan lezat.', 'Sarapan', 'Mudah', 10, 15, 2, 450, 15, 60, 18, 'https://lh3.googleusercontent.com/aida-public/AB6AXuDQm09g4wH-4r2jR6_lT1Q-h0_G8h1oR5w3R1z9q2l8f4Y2o1s5r6R6x9y1R1w9_h4r1o6y2R6y2R5y1Q', 1, 4.5, 85, '2026-05-09 08:30:00'),
(3, 'Soto Ayam Lamongan', 'soto-ayam-lamongan', 'Soto ayam berkuah kuning kental dengan taburan koya yang gurih.', 'Makan Siang', 'Sedang', 30, 60, 6, 320, 28, 15, 12, 'https://lh3.googleusercontent.com/aida-public/AB6AXuDQm09g4wH-4r2jR6_lT1Q-h0_G8h1oR5w3R1z9q2l8f4Y2o1s5r6R6x9y1R1w9_h4r1o6y2R6y2R5y1Q', 1, 4.9, 210, '2026-05-08 11:00:00'),
(4, 'Sate Lilit Bali', 'sate-lilit-bali', 'Sate ikan tenggiri khas Bali yang dililit pada batang serai.', 'Makan Malam', 'Sulit', 40, 30, 5, 280, 22, 8, 15, 'https://lh3.googleusercontent.com/aida-public/AB6AXuDQm09g4wH-4r2jR6_lT1Q-h0_G8h1oR5w3R1z9q2l8f4Y2o1s5r6R6x9y1R1w9_h4r1o6y2R6y2R5y1Q', 1, 4.7, 95, '2026-05-07 16:20:00'),
(5, 'Rendang Sapi Padang', 'rendang-sapi-padang', 'Daging sapi yang dimasak perlahan dengan rempah dan santan.', 'Makan Siang', 'Sulit', 30, 180, 8, 550, 35, 12, 40, 'https://lh3.googleusercontent.com/aida-public/AB6AXuDQm09g4wH-4r2jR6_lT1Q-h0_G8h1oR5w3R1z9q2l8f4Y2o1s5r6R6x9y1R1w9_h4r1o6y2R6y2R5y1Q', 1, 5.0, 450, '2026-05-06 09:15:00'),
(6, 'Gado-Gado Betawi', 'gado-gado-betawi', 'Salad sayur rebus dengan saus kacang yang kental dan gurih.', 'Makan Siang', 'Mudah', 20, 15, 3, 310, 12, 35, 18, 'https://lh3.googleusercontent.com/aida-public/AB6AXuDQm09g4wH-4r2jR6_lT1Q-h0_G8h1oR5w3R1z9q2l8f4Y2o1s5r6R6x9y1R1w9_h4r1o6y2R6y2R5y1Q', 1, 4.6, 110, '2026-05-05 12:45:00'),
(7, 'Opor Ayam Spesial', 'opor-ayam-spesial', 'Ayam kampung kuah santan bumbu kuning untuk hidangan lebaran.', 'Makan Malam', 'Sedang', 25, 45, 6, 420, 30, 10, 28, 'https://lh3.googleusercontent.com/aida-public/AB6AXuDQm09g4wH-4r2jR6_lT1Q-h0_G8h1oR5w3R1z9q2l8f4Y2o1s5r6R6x9y1R1w9_h4r1o6y2R6y2R5y1Q', 1, 4.8, 175, '2026-05-04 18:00:00'),
(8, 'Bubur Ayam Jakarta', 'bubur-ayam-jakarta', 'Bubur beras dengan kuah kaldu, suwiran ayam, dan kerupuk.', 'Sarapan', 'Sedang', 20, 60, 4, 290, 18, 45, 8, 'https://lh3.googleusercontent.com/aida-public/AB6AXuDQm09g4wH-4r2jR6_lT1Q-h0_G8h1oR5w3R1z9q2l8f4Y2o1s5r6R6x9y1R1w9_h4r1o6y2R6y2R5y1Q', 1, 4.7, 130, '2026-05-03 06:30:00'),
(9, 'Pempek Palembang', 'pempek-palembang', 'Olahan ikan tenggiri dan sagu dengan kuah cuko pedas asam.', 'Makan Siang', 'Sulit', 45, 60, 5, 380, 20, 40, 15, 'https://lh3.googleusercontent.com/aida-public/AB6AXuDQm09g4wH-4r2jR6_lT1Q-h0_G8h1oR5w3R1z9q2l8f4Y2o1s5r6R6x9y1R1w9_h4r1o6y2R6y2R5y1Q', 1, 4.9, 280, '2026-05-02 14:10:00'),
(10, 'Pisang Goreng Keju', 'pisang-goreng-keju', 'Cemilan manis pisang goreng dengan taburan keju parut dan coklat.', 'Sarapan', 'Mudah', 10, 10, 4, 250, 4, 45, 10, 'https://lh3.googleusercontent.com/aida-public/AB6AXuDQm09g4wH-4r2jR6_lT1Q-h0_G8h1oR5w3R1z9q2l8f4Y2o1s5r6R6x9y1R1w9_h4r1o6y2R6y2R5y1Q', 1, 4.5, 90, '2026-05-01 15:00:00');

-- --------------------------------------------------------

CREATE TABLE `ingredients` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `recipe_id` int(11) NOT NULL,
  `text` varchar(255) NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `recipe_id` (`recipe_id`),
  CONSTRAINT `ingredients_ibfk_1` FOREIGN KEY (`recipe_id`) REFERENCES `recipes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `ingredients` (`recipe_id`, `text`, `sort_order`) VALUES
(1, '1 ekor ayam kampung', 1),
(1, '1 buah jeruk nipis', 2),
(1, '1 sdt garam', 3),
(1, '3 sdm minyak goreng', 4);

-- --------------------------------------------------------

CREATE TABLE `steps` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `recipe_id` int(11) NOT NULL,
  `text` text NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `recipe_id` (`recipe_id`),
  CONSTRAINT `steps_ibfk_1` FOREIGN KEY (`recipe_id`) REFERENCES `recipes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `steps` (`recipe_id`, `text`, `image`, `sort_order`) VALUES
(1, 'Cuci bersih ayam, lumuri dengan perasan air jeruk nipis dan garam.', NULL, 1),
(1, 'Panaskan minyak, tumis bumbu halus hingga harum.', NULL, 2),
(1, 'Masukkan ayam, masak hingga berubah warna.', NULL, 3);

-- --------------------------------------------------------

CREATE TABLE `favorites` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `recipe_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_recipe` (`user_id`,`recipe_id`),
  KEY `recipe_id` (`recipe_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `favorites_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `favorites_ibfk_2` FOREIGN KEY (`recipe_id`) REFERENCES `recipes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

CREATE TABLE `ratings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `recipe_id` int(11) NOT NULL,
  `score` tinyint(4) NOT NULL,
  `comment` varchar(500) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_recipe_rating` (`user_id`,`recipe_id`),
  KEY `recipe_id` (`recipe_id`),
  CONSTRAINT `ratings_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `ratings_ibfk_2` FOREIGN KEY (`recipe_id`) REFERENCES `recipes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

CREATE TABLE `recipe_tags` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `recipe_id` int(11) NOT NULL,
  `tag` varchar(50) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `recipe_id` (`recipe_id`),
  CONSTRAINT `recipe_tags_ibfk_1` FOREIGN KEY (`recipe_id`) REFERENCES `recipes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

COMMIT;
