<?php
// templates/mazes/index.tpl.php

$mazes = $this->get('mazes');
$page = $this->get('page');
$totalPages = $this->get('total_pages');
$mazeUrlRoot = $this->get('maze_url_root'); // e.g. https://b.robnugen.com/art/mazes/

?>

<div class="mazes-list">
    <h1>Mazes</h1>

    <?php if (empty($mazes)): ?>
        <p>No mazes found.</p>
    <?php else: ?>
        <div class="grid">
            <?php foreach ($mazes as $maze): ?>
                <article class="maze-item">
                    <a href="/<?php echo htmlspecialchars($maze['maze_year']); ?>/<?php echo htmlspecialchars($maze['slug']); ?>/">
                        <?php if ($maze['image_path']): ?>
                            <img src="<?php echo htmlspecialchars($mazeUrlRoot . $maze['maze_year'] . '/' . $maze['image_path']); ?>"
                                 alt="<?php echo htmlspecialchars($maze['title']); ?>"
                                 style="max-width: 200px; height: auto;">
                        <?php else: ?>
                            <div class="no-image">No Image</div>
                        <?php endif; ?>
                        <h2><?php echo htmlspecialchars($maze['title']); ?></h2>
                    </a>
                    <time><?php echo date('M d, Y', strtotime($maze['published_at'])); ?></time>
                </article>
            <?php endforeach; ?>
        </div>

        <?php if ($totalPages > 1): ?>
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="/?page=<?php echo $page - 1; ?>">&laquo; Previous</a>
                <?php endif; ?>

                <span>Page <?php echo $page; ?> of <?php echo $totalPages; ?></span>

                <?php if ($page < $totalPages): ?>
                    <a href="/?page=<?php echo $page + 1; ?>">Next &raquo;</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<style>
    .grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
        gap: 20px;
    }
    .maze-item {
        border: 1px solid #ccc;
        padding: 10px;
        text-align: center;
    }
    .pagination {
        margin-top: 20px;
        text-align: center;
    }
</style>
