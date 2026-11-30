-- One row per maze, kept in step with mazes/mazes.json by the admin's
-- "Rebuild mazes" button (Maze\Importer). The maze text is never SQL, because
-- executeMultipleSQL() splits a file on semicolons and maze text is full of them.
--
-- maze_year and slug are the page's address, /<maze_year>/<slug>/, so the pair
-- is unique. created_at is the post's date as WordPress saved it, in whatever
-- zone that was. last_featured_at is UTC and is the only column the daily job
-- writes. NULL there means never featured, and such a maze is featured first.
-- Keep semicolons out of these comments.
CREATE TABLE `mazes` (
  `maze_id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `maze_year` SMALLINT UNSIGNED NOT NULL,
  `slug` VARCHAR(190) NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `body_html` MEDIUMTEXT NOT NULL,
  `created_at` DATETIME NOT NULL,
  `last_featured_at` DATETIME DEFAULT NULL,
  UNIQUE KEY `maze_year_slug` (`maze_year`, `slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;
