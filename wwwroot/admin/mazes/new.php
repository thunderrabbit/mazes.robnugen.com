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

$now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
$is_post = ($mla_request->server['REQUEST_METHOD'] ?? '') === 'POST';

// prepend.php has already rejected any POST without the CSRF token.
$form = $is_post ? \Maze\NewMazeForm::fromPost($mla_request->post) : \Maze\NewMazeForm::blank($now->format('Y-m-d'));

if ($is_post && $form->problems === []) {
    $maze_id = new \Maze\Store($mla_database)->add(
        $form->year(),
        $form->slug,
        $form->title,
        $form->bodyHtml(),
        $form->createdAt(),
    );
    if ($maze_id === null) {
        $form = $form->withProblem('A maze is already at /' . $form->year() . '/' . $form->slug . '/.');
    } else {
        // Save publishes: the new maze's page, its neighbours' and the top page.
        $rebuild = new \Maze\Rebuild(
            new \Maze\Queue($mla_database, $now),
            new \Maze\PageRenderer($config, $csrfProtect),
            new \Maze\StaticSite($config->app_path . '/wwwroot'),
        );
        // The maze is in the table whatever happens next. If its page cannot be
        // written (a full disk, a folder that cannot be made), say so on the
        // maze page, where the Rebuild button is, and not with an error page
        // that looks as if nothing was saved.
        $pages = '';
        try {
            $rebuild->run();
        } catch (\RuntimeException $e) {
            error_log('New maze ' . $maze_id . ' saved, but the rebuild failed: ' . $e->getMessage());
            $pages = '&pages=failed';
        }
        header('Location: /admin/mazes/?added=' . $maze_id . $pages, true, 303);
        exit;
    }
}

if ($is_post) {
    http_response_code(422);
}

$page = new \View\Template(config: $config, csrf: $csrfProtect, admin_count: $admin_count);
$page->setTemplate('admin/maze_new.tpl.php');
$page->set('form', $form);
$page->set('fresh', !$is_post);
$inner = $page->grabTheGoods();

$layout = new \View\Template(config: $config, csrf: $csrfProtect, admin_count: $admin_count);
$layout->setTemplate('layout/base.tpl.php');
$layout->set('page_title', 'New maze');
$layout->set('username', $is_logged_in->getLoggedInUsername());
$layout->set('is_admin', true);
$layout->set('page_content', $inner);
$layout->echoToScreen();
