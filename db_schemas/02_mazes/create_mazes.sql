CREATE TABLE `mazes` (
  `maze_id` INT AUTO_INCREMENT PRIMARY KEY,

  `title` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(255) NOT NULL,
  `url_year` INT DEFAULT NULL,
  `published_at` DATETIME DEFAULT NULL,
  `description` LONGTEXT,
  `image_path` VARCHAR(255) DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `slug` (`slug`)
);

CREATE INDEX idx_mazes_year_slug ON mazes (url_year, slug);
