<div class="PagePanel">
    What's up <?= $username ?>? <span class="PhpVersion">Running PHP <?= PHP_VERSION ?></span><br />
</div>
<h1>Welcome to the <?= htmlspecialchars($site_title) ?> Admin Dashboard</h1>
<p>Registration is <strong><?= $allow_registration ? 'open' : 'closed' ?></strong> to new users.
   Change <code>'allow_registration'</code> in <code>site_config.php</code>.</p>
<p>Password hashing: <?= htmlspecialchars($password_hashing ?? 'not checked') ?>.</p>
<p><a href="/admin/notifications/">Notifications</a>: <?= (int) ($due_notifications ?? 0) ?> due.</p>
<p><a href="/admin/mazes/">Mazes</a>: add a <a href="/admin/mazes/new.php">new maze</a>, or rebuild the maze pages.</p>
<p><a href="https://mg.robnugen.com/issues/create.php?project_id=49">Add an issue</a></p>
<?php
if ($has_pending_migrations) {
        echo "<h3>Pending DB Migrations</h3>";
        echo "<a href='/admin/migrate_tables.php'>Click here to migrate tables</a>";
    }
?>

<div class="fix">
    <p>Sentimental version: <?= $site_version ?></p>
</div>
