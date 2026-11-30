-- One row per maze. This table is the only copy of the mazes: the admin's
-- new-maze form writes it, and every maze page is a file written from it.
-- The 152 mazes that came from WordPress are in create_mazes_2_seed.sql beside
-- this file, which runs after it because files in a folder run alphabetically.
--
-- IF NOT EXISTS because the live site made this table from 03_mazes, before
-- the table moved to a prefix that is applied without an admin.
--
-- maze_year and slug are the page's address, /<maze_year>/<slug>/, so the pair
-- is unique. created_at is the post's date as WordPress saved it, in whatever
-- zone that was, or midnight of the day typed into the form. last_featured_at
-- is UTC and is the only column the daily job writes. NULL there means never
-- featured, and such a maze is featured first.
-- Keep semicolons out of these comments. A migration is split on every one.
CREATE TABLE IF NOT EXISTS `mazes` (
  `maze_id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `maze_year` SMALLINT UNSIGNED NOT NULL,
  `slug` VARCHAR(190) NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `body_html` MEDIUMTEXT NOT NULL,
  `created_at` DATETIME NOT NULL,
  `last_featured_at` DATETIME DEFAULT NULL,
  UNIQUE KEY `maze_year_slug` (`maze_year`, `slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;
