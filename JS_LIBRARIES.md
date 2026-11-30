# JavaScript libraries

The site loads no third-party JavaScript: no CDN script, no npm package, no
import map, no `import` statement, no build step.

## Third-party libraries

None.

## The site's own scripts

### `wwwroot/js/send-as-hex.js`

Sends each password field as the hex of its UTF-8 bytes (under `<name>_hex`) so
DreamHost's firewall never reads the password. `classes/Input/PasswordField.php`
decodes it. It needs no library. Written in plain browser JavaScript, so it
needs only `TextEncoder` and `FormDataEvent`.

Loaded at, each spelled exactly as the template has it
(`Version\Site::SEMVER` is the cache-busting path segment; `wwwroot/js/.htaccess`
strips it, so the file served is always `wwwroot/js/send-as-hex.js`):

- `templates/login/index.tpl.php:11`: `src="/js/<?= \Version\Site::SEMVER ?>/send-as-hex.js"`
- `templates/login/register.tpl.php:11`: `src="/js/<?= \Version\Site::SEMVER ?>/send-as-hex.js"`
- `templates/profile/index.tpl.php:59`: `src="/js/<?= \Version\Site::SEMVER ?>/send-as-hex.js"`

How: a copy in the repo. Needs: nothing.

### `wwwroot/js/maze-form.js`

The admin's new-maze form. It fills in the slug from the title and the image
name from the slug, opens badmin's upload popup
(`https://badmin.robnugen.com/upload/?return=mazes`), and adds a row to the form
for each image badmin reports with `postMessage`. A message is used only if it
came from `https://badmin.robnugen.com`, from the popup this page opened, and
every address in it is under `https://b.robnugen.com/art/mazes/`. Rows are built
with DOM calls, never `innerHTML`. `classes/Maze/NewMazeForm.php` checks the
same values again on Save. It needs no library. Written in plain browser
JavaScript, so it needs only `Intl.DateTimeFormat` and Unicode property escapes
in regular expressions.

Loaded at:

- `templates/admin/maze_new.tpl.php:62`: `src="/js/<?= \Version\Site::SEMVER ?>/maze-form.js"`

How: a copy in the repo. Needs: nothing.

### Inline `<script>` blocks

- `templates/admin/migrate_tables.tpl.php:2`: applies migrations from the admin
  dashboard with `fetch()`, sending the `X-CSRF-Token` header.

## Notes for later steps

- Nothing to upgrade, so every library step in this track has nothing to do on
  this site.
- `image_work/review/index.html` has an inline `<script>`. `image_work/` is not
  in git and is not served; it is a local working folder.
- `Security\Headers` sets no `script-src`, because of the inline block above.
  Moving that block to a file would allow one.
- `Security\Headers` must not send `Cross-Origin-Opener-Policy`: the upload
  popup answers through `window.opener`, which that header cuts.
