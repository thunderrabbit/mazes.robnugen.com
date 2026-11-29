<?php

declare(strict_types=1);

# Extract DreamHost project root: /home/username/domain.com
preg_match('#^(/home/[^/]+/[^/]+)#', __DIR__, $matches);
include_once $matches[1] . '/prepend.php';

/**
 * Set up by prepend.php.
 *
 * @var \Config\Settings $config
 * @var \PDO $mla_database
 * @var \Database\DBExistaroo $dbExistaroo
 * @var \Auth\IsLoggedIn $is_logged_in
 * @var \Security\CSRFProtectaroo $csrfProtect
 * @var int $admin_count
 */

if (!$is_logged_in->isLoggedIn() || !$is_logged_in->isAdmin()) {
    header('Location: /login/');
    exit;
}

// The migration that makes the `mazes` table. Until it is applied there is nothing to rebuild.
$table_missing = in_array('03_mazes/create_mazes.sql', $dbExistaroo->getPendingMigrations(), true);
$queue = new \Maze\Queue($mla_database, new \DateTimeImmutable('now', new \DateTimeZone('UTC')));

$result = null;
$refused = '';

// prepend.php has already rejected any POST without the CSRF token.
if (!$table_missing && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $json = @file_get_contents($config->app_path . '/mazes/mazes.json');
    if ($json === false) {
        $refused = 'mazes/mazes.json is missing or cannot be read.';
    } else {
        $rebuild = new \Maze\Rebuild(
            new \Maze\Importer($mla_database),
            $queue,
            new \Maze\PageRenderer($config, $csrfProtect),
            new \Maze\StaticSite($config->app_path . '/wwwroot'),
        );
        try {
            $result = $rebuild->run($json);
        } catch (\Maze\EBadMazeFile $e) {
            $refused = $e->getMessage();
        }
    }
}

$page = new \View\Template(config: $config, csrf: $csrfProtect, admin_count: $admin_count);
$page->setTemplate('admin/mazes.tpl.php');
$page->set('table_missing', $table_missing);
// Looking at this page features nothing: featuredToday() only reads.
$page->set('maze_count', $table_missing ? 0 : count($queue->inRingOrder()));
$page->set('featured_today', $table_missing ? null : $queue->featuredToday());
$page->set('result', $result);
$page->set('refused', $refused);
$inner = $page->grabTheGoods();

$layout = new \View\Template(config: $config, csrf: $csrfProtect, admin_count: $admin_count);
$layout->setTemplate('layout/base.tpl.php');
$layout->set('page_title', 'Mazes');
$layout->set('username', $is_logged_in->getLoggedInUsername());
$layout->set('is_admin', true);
$layout->set('page_content', $inner);
$layout->echoToScreen();
