<?php
// templates/mazes/maze.tpl.php

$maze = $this->get('maze');
$mazeUrlRoot = $this->get('maze_url_root'); // e.g. https://b.robnugen.com/art/mazes/
?>

<div class="maze-single">
    <h1><?php echo htmlspecialchars($maze['title']); ?></h1>

    <div class="maze-image">
        <?php if ($maze['image_path']): ?>
            <img src="<?php echo htmlspecialchars($mazeUrlRoot . $maze['maze_year'] . '/' . $maze['image_path']); ?>"
                 alt="<?php echo htmlspecialchars($maze['title']); ?>"
                 style="max-width: 100%; height: auto;">
        <?php else: ?>
            <div class="no-image">No Image</div>
        <?php endif; ?>
    </div>

    <div class="maze-meta">
        <time>Published: <?php echo date('M d, Y', strtotime($maze['published_at'])); ?></time>

        <?php if ($maze['description']): ?>
            <div class="description">
                <?php echo $maze['description']; // Allowing HTML for now as description contained HTML links ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="navigation">
        <a href="/">&laquo; Back to Mazes</a>
    </div>
</div>

<style>
    .maze-single {
        max-width: 800px;
        margin: 0 auto;
        padding: 20px;
    }
    .maze-image {
        margin-bottom: 20px;
    }
    .description {
        margin-top: 20px;
        line-height: 1.6;
    }
    .navigation {
        margin-top: 40px;
        border-top: 1px solid #eee;
        padding-top: 20px;
    }
</style>
