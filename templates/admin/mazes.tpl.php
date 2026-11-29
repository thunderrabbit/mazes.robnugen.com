<?php
/**
 * The admin's maze page: how many mazes there are, which is today's, and the
 * button that rebuilds them from mazes/mazes.json.
 *
 * Reads: $table_missing (the 03_mazes migration is not applied yet),
 * $maze_count, $featured_today (?\Maze\Maze), $result (?\Maze\RebuildResult,
 * the press just made) and $refused (why that press did nothing, or '').
 */
?>
<div class="PagePanel">
    <h2>Mazes</h2>
    <p><a href="/admin/">&larr; Admin</a></p>
<?php if ($table_missing): ?>
    <p><strong>Apply the 03_mazes migration first</strong>:
        <a href="/admin/migrate_tables.php">pending migrations</a>.</p>
<?php else: ?>
    <?php if ($refused !== ''): ?>
        <p><strong>Nothing was changed.</strong> <?= htmlspecialchars($refused) ?></p>
    <?php endif; ?>
    <?php if ($result !== null): ?>
        <p><strong>Rebuilt.</strong>
            <?= (int) $result->import->added ?> added,
            <?= (int) $result->import->updated ?> updated,
            <?= (int) $result->import->removed ?> removed;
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
    <p><small>Reads <code>mazes/mazes.json</code>, makes the table match it, writes every maze's page and
        refreshes the top page. It never changes when a maze was last featured.</small></p>
<?php endif; ?>
</div>
