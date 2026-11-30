<?php
/**
 * The layout of a public maze page. Maze\PageRenderer writes it to a static
 * file, so it shows nothing that depends on who is looking: no menu partial,
 * no CSRF field, no username. The one menu link goes to /profile/, which is
 * PHP and sends a logged-out visitor on to /login/.
 *
 *   $page_title    "<maze title> | <site title>"
 *   $site_title    the site's name
 *   $page_content  the rendered maze/page.tpl.php
 */
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= htmlspecialchars($page_title) ?></title>
<link rel="stylesheet" href="/css/<?= \Version\Site::SEMVER ?>/maze.css">
</head>
<body>
<div class="page">

  <header class="site">
    <a class="name" href="/"><?= htmlspecialchars($site_title) ?></a>
    <nav><a href="/profile/">Profile</a></nav>
  </header>

<?= $page_content ?>

</div>
</body>
</html>
