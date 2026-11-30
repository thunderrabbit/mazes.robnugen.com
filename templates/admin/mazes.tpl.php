<?php
/**
 * The admin's maze page: how many mazes there are, which is today's, and the
 * button that writes every maze's page again from the table.
 *
 * Reads: $maze_count, $featured_today (?\Maze\Maze) and $result
 * (?\Maze\RebuildResult, the press just made).
 */
?>
<div class="PagePanel">
    <h2>Mazes</h2>
    <p><a href="/admin/">&larr; Admin</a></p>
    <?php if ($result !== null): ?>
        <p><strong>Rebuilt.</strong>
            <?= (int) $result->pages_written ?> pages written,
            <?= count($result->pages_removed) ?> pages removed.
            <?php if ($result->top_path === null): ?>
                The top page was left as it was.
            <?php endif; ?></p>
    <?php endif; ?>
    <p><?= (int) $maze_count ?> mazes in the table.
        <?php if ($featured_today !== null): ?>
            Today's is <a href="<?= htmlspecialchars($featured_today->path()) ?>"><?= htmlspecialchars($featured_today->title) ?></a>.
        <?php else: ?>
            No maze has been featured yet today (UTC).
        <?php endif; ?></p>
    <form action="/admin/mazes/" method="POST">
        <?= $csrf->field() ?>
        <button type="submit">Rebuild mazes</button>
    </form>
    <p><small>Writes every maze's page from the table, removes the pages of mazes that are gone and
        refreshes the top page. It never changes when a maze was last featured.</small></p>
</div>
