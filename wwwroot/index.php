<?php

# Must include here because DH runs FastCGI https://www.phind.com/search?cache=zfj8o8igbqvaj8cm91wp1b7k
# Extract DreamHost project root: /home/username/domain.com
preg_match('#^(/home/[^/]+/[^/]+)#', __DIR__, $matches);
include_once $matches[1] . '/prepend.php';

$debugLevel = intval(value: $_GET['debug']) ?? 0;
if($debugLevel > 0) {
    echo "<pre>Debug Level: $debugLevel</pre>";
}

if($is_logged_in->isLoggedIn()){
    // Logged in - show maze content
    $mazes = new Mazes($mla_database);

    // Simple Routing
    $requestUri = $_SERVER['REQUEST_URI'];
    $path = parse_url($requestUri, PHP_URL_PATH);

    $page = new \Template($config);
    $page->setTemplate("layout/admin_base.tpl.php");
    $page->set("page_title", "Mazes");
    $page->set("username", $is_logged_in->getLoggedInUsername());
    $page->set("site_version", SENTIMENTAL_VERSION);

    $inner_page = new \Template($config);

    // Regex for /YYYY/slug/
    if (preg_match('#^/(\d{4})/([^/]+)/?$#', $path, $matches)) {
        $year = $matches[1];
        $slug = $matches[2];

        $maze = $mazes->getMazeByYearAndSlug($year, $slug);

        if ($maze) {
            $inner_page->setTemplate("mazes/maze.tpl.php");
            $inner_page->set("maze", $maze);
            $inner_page->set("maze_url_root", "https://b.robnugen.com/art/mazes/"); // Should be from config
            $page->set("page_title", $maze['title']);
        } else {
            // 404
            header("HTTP/1.0 404 Not Found");
            $inner_page->setTemplate("404.tpl.php"); // Assuming one exists or just simple message
             // Fallback for now if 404.tpl.php doesn't exist
             echo "404 Not Found";
             exit;
        }

    } else {
        // Default: Index
        $currentPage = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $perPage = 10;
        $offset = ($currentPage - 1) * $perPage;

        $list = $mazes->getMazes($perPage, $offset);
        $total = $mazes->getTotalCount();

        $inner_page->setTemplate("mazes/index.tpl.php");
        $inner_page->set("mazes", $list);
        $inner_page->set("page", $currentPage);
        $inner_page->set("total_pages", ceil($total / $perPage));
        $inner_page->set("maze_url_root", "https://b.robnugen.com/art/mazes/");
    }

    $inner_page->set("username", $is_logged_in->getLoggedInUsername());
    $inner_page->set("site_version", SENTIMENTAL_VERSION);
    $page->set("page_content", $inner_page->grabTheGoods());

    $page->echoToScreen();
    exit;
} else {
    echo "<h1>Slide on in!</h1>";
    echo "<p><a href='/login/'>Click here to log in</a></p>";
    exit;
}
