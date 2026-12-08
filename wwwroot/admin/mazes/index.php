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
 * @var \Auth\IsLoggedIn $is_logged_in
 * @var \Security\CSRFProtectaroo $csrfProtect
 * @var int $admin_count
 * @var \Mlaphp\Request $mla_request
 */

if (!$is_logged_in->isLoggedIn() || !$is_logged_in->isAdmin()) {
    header('Location: /login/');
    exit;
}

$queue = new \Maze\Queue($mla_database, new \DateTimeImmutable('now', new \DateTimeZone('UTC')));

$result = null;

// prepend.php has already rejected any POST without the CSRF token.
if (($mla_request->server['REQUEST_METHOD'] ?? '') === 'POST') {
    $rebuild = new \Maze\Rebuild(
        $queue,
        new \Maze\PageRenderer($config, $csrfProtect),
        new \Maze\StaticSite($config->app_path . '/wwwroot'),
    );
    $result = $rebuild->run();
}

$page = new \View\Template(config: $config, csrf: $csrfProtect, admin_count: $admin_count);
$page->setTemplate('admin/mazes.tpl.php');
// Looking at this page features nothing: featuredToday() only reads.
$store = new \Maze\Store($mla_database);
$page->set('mazes', $store->newestFirst());
$page->set('featured_today', $queue->featuredToday());
$page->set('result', $result);
// The new-maze form sends its admin back here with the id of what it saved.
$added_id = $mla_request->get['added'] ?? null;
$page->set(
    'added',
    is_string($added_id) && ctype_digit($added_id) && strlen($added_id) <= 9 ? $store->find((int) $added_id) : null,
);
$page->set('pages_failed', ($mla_request->get['pages'] ?? null) === 'failed');
$inner = $page->grabTheGoods();

$layout = new \View\Template(config: $config, csrf: $csrfProtect, admin_count: $admin_count);
$layout->setTemplate('layout/base.tpl.php');
$layout->set('page_title', 'Mazes');
$layout->set('username', $is_logged_in->getLoggedInUsername());
$layout->set('is_admin', true);
$layout->set('page_content', $inner);
$layout->echoToScreen();
