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
