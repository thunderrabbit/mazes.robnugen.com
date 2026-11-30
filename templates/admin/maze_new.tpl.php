<?php
/**
 * The admin's new-maze form. Save writes the `mazes` table and every maze
 * page (wwwroot/admin/mazes/new.php).
 *
 * Reads: $form (\Maze\NewMazeForm: what to show in each field, the images
 * already uploaded and the problems with the last Save) and $fresh (true
 * for a form nobody has typed in yet. The script then sets the date to
 * today where Rob is, since the server only knows today in UTC).
 *
 * wwwroot/js/maze-form.js fills in the slug and image name, opens badmin's
 * upload popup and adds one row to #maze-images per image it sends back.
 * A row it builds has the same parts as a row printed here.
 */
$e = static fn(string $text): string => htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
?>
<div class="PagePanel MazeForm">
    <h2>New maze</h2>
    <p><a href="/admin/mazes/">&larr; Mazes</a></p>
<?php if ($form->problems !== []): ?>
    <div class="MazeProblems" role="alert">
        <p><strong>Nothing was saved.</strong></p>
        <ul>
<?php foreach ($form->problems as $problem): ?>
            <li><?= $e($problem) ?></li>
<?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>
    <form id="maze-form" action="/admin/mazes/new.php" method="POST">
        <?= $csrf->field() ?>
        <p><label for="maze-title">Title</label>
            <input type="text" id="maze-title" name="title" maxlength="255" required value="<?= $e($form->title) ?>"></p>
        <p><label for="maze-slug">Slug</label>
            <input type="text" id="maze-slug" name="slug" maxlength="190" required value="<?= $e($form->slug) ?>">
            <small>The end of the maze's address. Lower-case letters, digits and hyphens. It cannot be changed later.</small></p>
        <p><label for="maze-date">Date</label>
            <input type="date" id="maze-date" name="date" required value="<?= $e($form->date) ?>"<?= $fresh ? ' data-fresh="1"' : '' ?>>
            <small>Its year is the start of the maze's address.</small></p>
        <p><label for="maze-description">Description</label>
            <textarea id="maze-description" name="description" rows="8" cols="60"><?= $e($form->description) ?></textarea>
            <small>Plain text. A blank line starts a new paragraph.</small></p>
        <p><label for="maze-image-name">Image name</label>
            <input type="text" id="maze-image-name" name="image_name" maxlength="100" value="<?= $e($form->image_name) ?>">
            <button type="button" id="maze-upload">Upload image</button>
            <small>Only a-z, 0-9, _ and -. badmin puts the date in front.</small></p>
        <p id="maze-upload-note" role="status"></p>
        <ul id="maze-images"><?php foreach ($form->images as $image): ?>
            <li class="maze-image">
                <img src="<?= $e($image->w1000) ?>" width="120" alt="">
                <input type="hidden" name="image_full[]" value="<?= $e($image->full) ?>">
                <input type="hidden" name="image_w1000[]" value="<?= $e($image->w1000) ?>">
                <input type="hidden" name="image_width[]" value="<?= (int) $image->width ?>">
                <input type="hidden" name="image_height[]" value="<?= (int) $image->height ?>">
                <label>Caption <input type="text" name="image_caption[]" value="<?= $e($image->caption) ?>"></label>
                <button type="button" class="maze-image-remove">Remove</button>
            </li>
        <?php endforeach; ?></ul>
        <p><button type="submit">Save maze</button>
            <small>Save publishes: the maze's page is live at once.</small></p>
    </form>
    <script src="/js/<?= \Version\Site::SEMVER ?>/maze-form.js" defer></script>
</div>
