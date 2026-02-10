CREATE TABLE `mazes` (
  `maze_id` INT AUTO_INCREMENT PRIMARY KEY,
  `maze_year` INT DEFAULT NULL, -- year maze was drawn
  `title` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(255) NOT NULL,
  `published_at` DATETIME DEFAULT NULL,
  `description` TEXT,
  `image_path` VARCHAR(255) DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `year_slug` (`maze_year`, `slug`)
);
