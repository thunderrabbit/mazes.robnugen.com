# New maze form: design

30 Nov 2026. Written by drMazey from a conversation with Rob and an exchange
with the badmin.robnugen.com Claude (jikan messages 2997 to 3001).

Lines marked **(Rob)** are his decisions. Lines marked **(call)** are
drMazey's, for him to overturn.

Rob approved this on 30 Nov 2026 with three changes, all folded in below:
the table is the only copy of the mazes and `mazes/mazes.json` goes, the
152 mazes become an automatic migration, and the form makes new mazes
only. Editing waits for mg issue 917.

## Intent

Rob wants to add a maze to mazes.robnugen.com from a browser: type the
title and description, upload the image, save, and the maze is live.
Before this a new maze meant hand-editing `mazes/mazes.json` on Lemur 13,
getting the image onto b.robnugen.com by hand, committing, deploying and
pressing "Rebuild mazes".

## Goals

- **(Rob)** The `mazes` table is the truth. Nothing else holds the mazes.
- **(Rob)** A "New maze" form in this site's admin that writes the table
  directly. No commit and no deploy to publish a maze.
- **(Rob)** An "Upload image" button that sends the image to
  b.robnugen.com through badmin, in a popup, the way Quick's Upload
  button does.
- **(Rob)** The 152 existing mazes are a low-numbered migration, applied
  automatically, for the remote case of installing the site somewhere new.
- The maze's page, its neighbours' pages and (when it applies) the top
  page are right as soon as Save returns.

## Non-goals

- The badmin half. The badmin Claude wrote that up for Rob separately.
  This document only fixes the contract between the two.
- **(Rob)** Editing a maze. That comes with mg issue 917: a web interface
  that edits Markdown and writes static HTML. Until then a saved maze is
  corrected in phpMyAdmin, followed by "Rebuild mazes".
- Deleting a maze from the admin. There has been no need yet.
- Drafts, previews, scheduling. Save publishes.
- **(call)** An export of the table. It existed in the first draft only
  to refresh `mazes.json`. The database's own backups are the backup.

## Anti-goals

- Nothing the form does may change a git-tracked file on the server. A
  dirty checkout blocks the next deploy.
- The page must not build HTML out of anything another window sent it
  without checking it. See "The message from badmin".
- Deploying this must not change one row of the live table, which already
  holds the 152 mazes.

## Constraints

- The framework's rules in `CLAUDE.md` all apply: CSRF is enforced in
  `prepend.php`, nothing changes state on a GET, PHPStan level 10, PSR-12,
  one class per file, no runtime dependencies, unit tests DB-free except
  in-memory SQLite, nothing PHP 8.5 cannot parse.
- The site loads no third-party JavaScript and has no build step
  (`JS_LIBRARIES.md`). The form's script is one plain file under
  `wwwroot/js/`, listed in that document, loaded with the
  `Version\Site::SEMVER` path segment, which is bumped.
- `Security\Headers` sends no `Cross-Origin-Opener-Policy`. Keep it that
  way: the popup needs `window.opener`. The popup is opened without
  `noopener`.
- mazes.robnugen.com and badmin/b.robnugen.com are different DreamHost
  users. Neither reads the other's files. The browser carries the image
  URLs across. No API key, no shared folder.
- Only an admin reaches any of this (`isLoggedIn() && isAdmin()`, as
  `/admin/mazes/` does today).
- `Database\Base::executeMultipleSQL()` splits a migration file on every
  semicolon, comments included. Maze text is full of them, so the seed
  migration writes each title and body as a hex literal.
- The form posts its fields as they are, with no hex transport like the
  password fields have. DreamHost's firewall refuses some POSTs by their
  content, so this was checked on 30 Nov 2026: the title and body of each
  of the 152 mazes were posted to the live `/admin/mazes/` without a
  token, and all 152 got the site's own "Request rejected" answer, which
  means the firewall let every one through to PHP. **(call)** If a later
  maze's text is refused, Save fails with the firewall's page and nothing
  is written; reword it, and build a hex transport only if that keeps
  happening.

## Approaches

Where the mazes live. The badmin Claude raised it, Rob chose.

- **(a) The `mazes` table, and nothing else. (Rob's choice.)** A maze can
  be added from anywhere. The JSON file was a second copy of the same
  data and is removed with the code that read it.
- **(b) The form only shows the finished JSON record** for Rob to paste
  into `mazes/mazes.json`, commit, deploy and Rebuild. Rejected: it
  defeats having a form.
- **The form appends to `mazes/mazes.json` on the server.** Rejected
  before it reached Rob: it dirties the server's checkout.
- **Keep the file as a seed that fills an empty table.** drMazey's
  suggestion, rejected by Rob: that is a migration's job.

## The mazes file goes

- `mazes/mazes.json`, `mazes/word_changes.tsv`, `Maze\Importer`,
  `Maze\ImportResult`, `Maze\EBadMazeFile` and their tests are removed.
  **(call)** So are `scripts/clean_posts.py` and its test: their only
  output was that file. All of it stays in git history.
- **(Rob)** The Docker try-out (`docker/`, `docker-compose.yml`) is
  removed. It existed to look at the site while WordPress still had the
  domain.
- "Rebuild mazes" stays, and reads only the table: it writes every maze's
  page with its neighbours, removes the pages of mazes that are gone and
  refreshes the top page. It is what Rob presses after a template change
  or a correction made in phpMyAdmin. `RebuildResult` loses its import
  counts.

### The seed migration

**(call)** A new folder `db_schemas/01_mazes/` with two files, applied in
this order because files in a folder run alphabetically:

- `create_mazes_1_table.sql`: the table as `03_mazes/create_mazes.sql`
  made it, but `CREATE TABLE IF NOT EXISTS`.
- `create_mazes_2_seed.sql`: one `INSERT IGNORE` per maze, 152 of them,
  generated once from `mazes/mazes.json` before that file is removed.
  Title and body are hex literals. Year, slug and the two times are
  written plainly, which the slug pattern makes safe.

`db_schemas/03_mazes/` is removed. The table has to exist before the seed
runs, and only the `00` and `01` prefixes are applied without an admin.

What happens where:

- **A new install:** both files run on the first request, with the other
  `01` schemas. The site has its 152 mazes before anyone logs in.
- **The live site:** both files show as unapplied on the first request
  after the deploy and are applied then. The table exists, so the first
  does nothing. All 152 mazes exist, and the table's unique key on year
  and slug makes every `INSERT IGNORE` do nothing. No row changes. The
  old `03_mazes/create_mazes.sql` row in `applied_DB_versions` is left.
- The seed is checked against a throwaway MySQL 8.0 before it is
  committed: on an empty table it gives the same 152 rows the file held,
  and on a full table it changes nothing.

## What gets built

### 1. The admin maze page, `/admin/mazes/`

Keeps the count, today's maze and the "Rebuild mazes" button. Gains:

- a **New maze** link;
- a list of every maze, newest `created_at` first: date and title, the
  title linked to its public page.

### 2. The form, `/admin/mazes/new.php`

| Field | Notes |
|---|---|
| Title | required, at most 255 characters |
| Slug | required, must match `Maze::SLUG_PATTERN`. **(call)** Filled in from the title by the script while Rob has not typed in it (lower-case, runs of anything but letters and digits become one hyphen). He can overwrite it. |
| Date | required, a real date, `YYYY-MM-DD`, defaults to today. Its year must match `Maze::YEAR_PATTERN` and is the address year. |
| Image name | ASCII only (`a-z`, `0-9`, `_`, `-`). Not stored: it is only what the popup is given. **(call)** Suggested from the slug with hyphens turned to underscores when the slug is ASCII, empty otherwise. Rob's standing rule is that he picks every image name. This is a suggestion he edits here or in badmin, and badmin adds the date in front. |
| Description | plain text. A blank line starts a new paragraph. |
| Images | none or more, each added by the Upload button. Per image: a small preview, one **caption** box, a Remove button. |

**(call)** A new maze's `created_at` is the date with the time
`00:00:00`. The site shows only the day.

**(call)** A maze can be saved with no image.

The body is printed unescaped on the public page, as it always has been.
That is acceptable because only an admin can write it, and the form
builds it from escaped text and checked URLs.

On Save (POST, CSRF already checked by `prepend.php`):

- Everything is validated on the server, whatever the script did. Any
  problem redisplays the form with what was typed and every problem
  listed. Nothing is written.
- A maze whose year and slug already exist is refused.
- The maze is inserted with `last_featured_at` NULL, so it is the next
  maze the daily pick features.
- Then `Maze\Rebuild::run()`: every maze page is written again with its
  neighbours and the top page refreshed. All pages, not just three,
  because that code exists, is tested, and 153 small files take no
  noticeable time.
- Then a redirect (303) to `/admin/mazes/` with a line naming the maze
  and linking its page. **(call)** The line is carried in the query
  string as the maze's id, and the page looks the maze up. No session
  flash.

### 3. From what was typed to `body_html`

A small class with no database in it:

- Description: split on blank lines, each piece trimmed, escaped and
  wrapped in `<p>`. A single line break inside a paragraph stays a line
  break in the source and so shows as a space.
- Each image, in order, after the paragraphs, in exactly the shape the
  152 existing mazes use:

  ```html
  <figure class="maze"><a href="FULL"><img src="W1000" width="W" height="H" alt="CAPTION"></a><figcaption>CAPTION</figcaption></figure>
  ```

  **(call, confirmed by Rob)** One caption box per image, used for both
  the alt text and the caption. An empty caption gives the maze's title
  as alt and no `<figcaption>`, which is what `scripts/clean_posts.py`
  did for images with no alt.
- Pieces are joined with a newline and the body ends with one, as the
  existing bodies do.

### 4. The Upload button and the message from badmin

Agreed with the badmin Claude (jikan 2998 to 3001).

The button opens

    https://badmin.robnugen.com/upload/?return=mazes&name=<image name>&date=<YYYY-MM-DD>

in a popup, keeping the window it gets back. `name` is the Image name
field and `date` the Date field, so the file's folder
(`art/mazes/<yyyy>/`), its date prefix and the maze's address year all
agree. If the Image name is empty the button says so instead of opening.

badmin files the image and posts one message per upload to the opener, at
exactly `https://mazes.robnugen.com`:

    {type: 'maze-images', v: 1, images: [{full, w1000, thumb, width, height}, ...]}

`width` and `height` are the `_1000` file's real size on disk, after any
EXIF rotation has been baked in. A closed popup posts nothing. A
half-failed batch posts what was saved and stays open showing the errors.
If every image failed, nothing is posted.

What badmin built (jikan 3002, its branch `maze-uploads`, not deployed on
30 Nov 2026), which this side has to fit:

- `name` is accepted only if it matches `[A-Za-z0-9 _-]{1,100}` after
  trimming. Anything else is dropped silently and badmin's name box is
  empty.
- `date` must be a real date from 2000-01-01 to tomorrow in Tokyo.
  Anything else is dropped silently and the image is filed under today's
  year. So the form refuses to open the popup with a date outside that
  range. A maze dated further ahead than tomorrow can still be saved. It
  just cannot have its image uploaded from the form that day.
- In this mode the popup always saves under `art/mazes/<yyyy>/`.
- The file name badmin stores holds only `a-z`, `0-9`, `_` and `-`
  (jikan 3000: its `ImageName` turns every run of anything else, a space
  included, into one `_`), then one dot and the image's real type
  (`.jpeg`, `.png`). So every URL it sends fits the pattern Save checks
  below, whatever Rob types in the popup's name box.
- A logged-out popup goes through badmin's login and comes back with
  `return`, `name` and `date` intact.

**(call)** How the Upload button gets checked: by hand, on the live site,
once both halves are deployed. badmin posts only to
`https://mazes.robnugen.com`, so nothing local can receive the message,
and no stub popup is built to pretend. Until badmin
is deployed the form works for everything except Upload. The plan ends
with that check, done with Rob.

The listener ignores a message unless all of these hold:

- `event.origin === 'https://badmin.robnugen.com'`;
- `event.source` is the popup this page opened (Rob may have other badmin
  tabs);
- `type` is `'maze-images'` and `v` is `1`;
- `images` is a list, and in every entry `full`, `w1000` and `thumb` are
  strings starting with `https://b.robnugen.com/art/mazes/` and `width`
  and `height` are positive whole numbers.

**(call)** `full` and `w1000` are also held to the same pattern Save uses
(below) as they arrive. An image Save would refuse is then named in a
line on the form at once, and no row is added for it, so Rob never fills
in a caption for an image that cannot be saved.

For each image it adds a row to the form built with DOM calls (never
`innerHTML`): the thumbnail, the caption box, a Remove button, and hidden
fields for `full`, `w1000`, `width`, `height`. Field names are arrays
(`image_full[]` and so on) so several images post in order.

The server checks the same things again on Save and does not trust the
hidden fields: the two URLs must match

    \Ahttps://b\.robnugen\.com/art/mazes/[0-9]{4}/[A-Za-z0-9_-]+\.[A-Za-z0-9]+\z

(the `thumb` URL is not posted; it is only the preview), width and height
must be whole numbers from 1 to 20000, and the four lists must be the
same length as the captions. **(call)** The pattern is tight on purpose:
these strings go into public HTML.

The script lives in `wwwroot/js/maze-form.js`, is loaded only by the form
page, and is added to `JS_LIBRARIES.md`. The origins are constants at the
top of the file.

## Where the code goes

Left to the builder, with these fixed points:

- New classes go in `classes/Maze/`, one per file. Expect roughly: one
  that reads and adds mazes in the table, one that validates the posted
  form into either a list of problems or clean values, and one that
  builds `body_html`.
- Entry scripts in `wwwroot/admin/mazes/` stay thin: check admin, call
  classes, hand a template its variables.
- Templates in `templates/admin/`. Every form carries `$csrf->field()`.
- SQL in classes stays portable so the unit suite can run it on in-memory
  SQLite, as `MazeQueueTest` does with `Tests/Unit/MazeTables.php`.
- Unit tests for every class, and one that reads the seed migration and
  checks it has 152 statements, no semicolon inside any of them, and
  years and slugs that fit `Maze`'s patterns. No test for the browser
  script. The server-side checks are what is tested.

## Documents to bring up to date

- `docs/superpowers/specs/2026-11-29-maze-site-design.md`: a note at its
  top that the file, the importer and the Docker try-out are gone, and
  its "Where it stands".
- `README.md` and `CLAUDE.md` wherever they mention the mazes file, the
  `03_mazes` migration or the try-out.
- `JS_LIBRARIES.md`.

## Open, for Rob

Not part of this build, but raised on 30 Nov: the job that changes the
top page already changes it once per UTC day. Cron wakes it every hour
only because DreamHost's cron keeps US Pacific time with daylight
saving, so no fixed hour is always just after midnight UTC. Rob has
said it is meant to be a daily job. Either the cron line becomes one
run a day (the top page then changes some hours after UTC midnight,
which hour shifting with daylight saving), or the hourly wake-up stays
and only its name is misleading.

## Where it stands (30 Nov 2026)

Built on branch `add-new-mazes`, inside the bubble opened by "BEGIN allow
adding mazes via badmin". Not pushed, not deployed, bubble open. The unit
suite, phpcs and PHPStan pass. Plan: `docs/superpowers/plans/2026-11-30-new-maze-form.md`.

What exists:

- `db_schemas/01_mazes/`: the table and the 152 mazes. `03_mazes/` is gone.
- `Maze\Rebuild` reads only the table. The importer, `mazes/`,
  `scripts/clean_posts.py` and the Docker try-out are removed.
- `Maze\Store`, `Maze\MazeImage`, `Maze\BodyHtml`, `Maze\NewMazeForm`.
- `/admin/mazes/new.php` with `templates/admin/maze_new.tpl.php` and
  `wwwroot/js/maze-form.js`. `/admin/mazes/` links it and lists every maze.

What was checked, and how:

- The seed, on a throwaway MySQL 8.0: an empty table gets the same 152
  rows `mazes.json` held, every column, byte for byte.
- The whole site once in a throwaway copy of the old try-out, kept outside
  the repo: a new install applies both `01_mazes` files on its first
  request, and Save adds the row, writes the page and its neighbours, and
  refuses a duplicate and a bad post with what was typed still shown.
- **What the deploy does to the live table:** that copy was put in the
  live site's state (table full, the two `01_mazes` files unapplied). The
  next request applied both and the table's checksum did not change. One
  side effect: MySQL still hands each ignored insert an id, so the next
  maze's `maze_id` is about 152 higher than the last. Nothing reads the
  gap.
- The script, in node against a stand-in page: the slug and image name
  rules, every refusal of the Upload button, and every check on a message.

Not checked, and why:

- **The Upload button with the real badmin.** badmin's half (its branch
  `maze-uploads`) is not deployed, and it posts only to
  `https://mazes.robnugen.com`. This is the check to do with Rob on the
  live site once both are deployed. Until then the form saves mazes
  without images.
- The script in a real browser. The copy's certificate was self-signed
  and the browser tool refuses those.

Calls made while building, beyond those above:

- `Maze\Store::add()` lets the table's unique key refuse a duplicate and
  then asks the table whether that was the error, so it works the same in
  MySQL and SQLite and two saves at once cannot both win.
- A new form's date is today in UTC from the server, and the script
  changes it to today where the browser is. UTC is still yesterday in
  Adelaide until 10:30.
- A maze needs a description or an image. A post with neither is refused.
- Text that is not valid UTF-8 reads as empty.
- A form that failed is answered with status 422.
