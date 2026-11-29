<?php

declare(strict_types=1);

# Must include here because DH runs FastCGI https://www.phind.com/search?cache=zfj8o8igbqvaj8cm91wp1b7k
# Extract DreamHost project root: /home/username/domain.com
preg_match('#^(/home/[^/]+/[^/]+)#', __DIR__, $matches);
include_once $matches[1] . '/prepend.php';

// The top page is a static file, wwwroot/index.html, a copy of the day's maze
// (Maze\StaticSite). The server reaches this script only before the first
// "Rebuild mazes" has written that file. /profile/ sends a visitor who is not
// logged in on to /login/.
header(header: "Location: /profile/");
exit;
