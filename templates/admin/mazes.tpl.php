<?php
/**
 * The admin's maze page: the link to the new-maze form, how many mazes
 * there are, which is today's, the button that writes every maze's page
 * again from the table, and every maze.
 *
 * Reads: $mazes (list<\Maze\Maze>, in the order to list them),
 * $featured_today (?\Maze\Maze), $result (?\Maze\RebuildResult, the press
 * just made), $added (?\Maze\Maze, the maze the form just saved) and
 * $pages_failed (true if that save could not write the maze pages).
 */
?>
<div class="PagePanel">
    <h2>Mazes</h2>
    <p><a href="/admin/">&larr; Admin</a></p>
    <?php if ($added !== null && $pages_failed): ?>
        <p><strong>Saved</strong> <?= htmlspecialchars($added->title) ?>, but the maze pages could not be written. Press Rebuild mazes to try again.</p>
    <?php elseif ($added !== null): ?>
        <p><strong>Added</strong> <a href="<?= htmlspecialchars($added->path()) ?>"><?= htmlspecialchars($added->title) ?></a>.</p>
    <?php endif; ?>
    <?php if ($result !== null): ?>
        <p><strong>Rebuilt.</strong>
            <?= (int) $result->pages_written ?> pages written,
            <?= count($result->pages_removed) ?> pages removed.
            <?php if ($result->top_path === null): ?>
                The top page was left as it was.
            <?php endif; ?></p>
    <?php endif; ?>
    <p><a href="/admin/mazes/new.php">New maze</a></p>
    <p><?= count($mazes) ?> mazes in the table.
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
<?php if ($mazes !== []): ?>
    <table class="MazeList">
        <thead><tr><th>Date</th><th>Maze</th></tr></thead>
        <tbody>
<?php foreach ($mazes as $maze): ?>
            <tr>
                <td><?= htmlspecialchars(substr($maze->created_at, 0, 10)) ?></td>
                <td><a href="<?= htmlspecialchars($maze->path()) ?>"><?= htmlspecialchars($maze->title) ?></a></td>
            </tr>
<?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
</div>
