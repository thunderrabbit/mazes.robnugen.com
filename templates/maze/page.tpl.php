<?php
/**
 * One maze: its title line, the post's own words and images, and the ring.
 *
 *   $maze          \Maze\Maze
 *   $prev, $next   \Maze\Maze, its neighbours in feature order
 *   $created_day   "2011-03-29", for the datetime attribute
 *   $created_text  "29 March 2011"
 *
 * $maze->body_html is HTML already, so it is not escaped here: the mazes
 * from WordPress were cleaned down to a short list of tags when they were
 * seeded, and the admin's new-maze form builds its own (Maze\BodyHtml).
 */
?>
  <main>
    <div class="maze-head">
      <h1><?= htmlspecialchars($maze->title) ?></h1>
      <time datetime="<?= htmlspecialchars($created_day) ?>"><?= htmlspecialchars($created_text) ?></time>
    </div>

    <div class="text">
<?= $maze->body_html ?>
    </div>
  </main>

  <nav class="ring" aria-label="Mazes in feature order">
    <a href="<?= htmlspecialchars($prev->path()) ?>" rel="prev">&larr; prev</a>
    <a href="<?= htmlspecialchars($next->path()) ?>" rel="next">next &rarr;</a>
  </nav>
