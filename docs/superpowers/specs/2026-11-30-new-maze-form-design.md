# New maze form: design

30 Nov 2026. Written by drMazey from a conversation with Rob and an exchange
with the badmin.robnugen.com Claude (jikan messages 2997 to 3001).

Lines marked **(Rob)** are his decisions. Lines marked **(call)** are
drMazey's, for him to overturn.

## Intent

Rob wants to add a maze to mazes.robnugen.com from a browser: type the
title and description, upload the image, save, and the maze is live.
Today a new maze means hand-editing `mazes/mazes.json` on Lemur 13,
getting the image onto b.robnugen.com by hand, committing, deploying and
pressing "Rebuild mazes".

## Goals

- **(Rob)** A "New maze" form in this site's admin that writes the
  `mazes` table directly. No commit and no deploy to publish a maze.
- **(Rob)** The same form edits any existing maze.
- **(Rob)** An "Upload image" button that sends the image to
  b.robnugen.com through badmin, in a popup, the way Quick's Upload
  button does.
- The maze's page, its neighbours' pages and (when it applies) the top
  page are right as soon as Save returns.
- The table can be downloaded as `mazes.json`, so git still holds a copy.

## Non-goals

- The badmin half. The badmin Claude writes that up for Rob separately.
  This document only fixes the contract between the two.
- Markdown. Maze text stays HTML in the table. mg issue 917 converts it
  later.
- Deleting a maze from the admin. There has been no need yet.
- Drafts, previews, scheduling. Save publishes.
- Changing a maze's address after it exists.

## Anti-goals

- A press of "Rebuild mazes" must never undo something Rob did in the
  form. Today it would: see "The mazes file stops being the truth".
- Nothing the form does may change a git-tracked file on the server. A
  dirty checkout blocks the next deploy.
- The page must not build HTML out of anything another window sent it
  without checking it. See "The message from badmin".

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

Where Save puts the record. The badmin Claude raised it, Rob chose.

- **(a) The form writes the `mazes` table. (Rob's choice.)** A maze can be
  added from anywhere. Costs: the table, not the file, is now the truth,
  so the database is the only copy of a new maze until an export is
  committed, and "Rebuild mazes" has to stop overwriting the table from
  the file.
- **(b) The form only shows the finished JSON record** for Rob to paste
  into `mazes/mazes.json`, commit, deploy and Rebuild. Nothing new on the
  server and git stays the truth, but every maze needs Rob at Lemur 13.
  Rejected: it defeats having a form.
- **The form appends to `mazes/mazes.json` on the server.** Rejected
  before it reached Rob: it dirties the server's checkout.

New only, or new and edit: **(Rob) new and edit.** With new only, a typo
in a form-made maze could be fixed only by export, edit, deploy, rebuild.

## The mazes file stops being the truth

Today `Maze\Importer` makes the table match `mazes/mazes.json`: adds,
updates, and deletes what the file lacks. Once the form writes the table,
both the delete and the update are wrong. The delete would remove a
form-made maze. The update would put back the file's older text over an
edit made in the form.

**(call)** So the importer becomes a seed: it adds every maze in the file
that the table does not have (by year and slug) and leaves every existing
row alone. Nothing is updated and nothing is removed. This is narrower
than what Rob was told in conversation ("add and update only"); it is the
first thing for him to check.

What follows from that:

- `mazes/mazes.json` is the seed of a new install and a backup. On an
  empty table "Rebuild mazes" still loads all of it.
- To change a maze, use the form. Editing the file on Lemur 13 no longer
  reaches a maze the table already has.
- `ImportResult` loses what no longer happens (`updated`, `removed`), and
  the admin page's "Rebuilt." line and small print say what the button now
  does.
- The whole-file validation and the single transaction stay.

## What gets built

### 1. The admin maze page, `/admin/mazes/`

Keeps the count, today's maze and the "Rebuild mazes" button. Gains:

- a **New maze** link;
- an **Export mazes.json** link;
- a list of every maze, newest `created_at` first: date, title linked to
  its public page, and an **Edit** link.

### 2. The form, `/admin/mazes/edit.php`

One page for both. Without `maze_id` it is a new maze; with
`?maze_id=N` it edits that one (404 for an id that does not exist).

Fields for a new maze:

| Field | Notes |
|---|---|
| Title | required, at most 255 characters |
| Slug | required, must match `Maze::SLUG_PATTERN`. **(call)** Filled in from the title by the script while Rob has not typed in it (lower-case, runs of anything but letters and digits become one hyphen); he can overwrite it. |
| Date | required, a real date, `YYYY-MM-DD`, defaults to today. Its year must match `Maze::YEAR_PATTERN` and is the address year. |
| Image name | ASCII only (`a-z`, `0-9`, `_`, `-`). Not stored: it is only what the popup is given. **(call)** Suggested from the slug with hyphens turned to underscores when the slug is ASCII, empty otherwise. Rob's standing rule is that he picks every image name; this is a suggestion he edits here or in badmin, and badmin adds the date in front. |
| Description | plain text. A blank line starts a new paragraph. |
| Images | none or more, each added by the Upload button. Per image: a small preview, one **caption** box, a Remove button. |

**(call)** A new maze's `created_at` is the date with the time
`00:00:00`. The site shows only the day. On an edit, if the day is
unchanged the stored `created_at` is kept exactly, time and all: the 152
WordPress mazes carry real times, and fixing a typo must not reset them
or reorder the export. If the day changes, the new day gets `00:00:00`.

**(call)** A maze can be saved with no image. Nothing stops Rob adding
one by editing.

Editing differs in three ways:

- **Slug and year are shown, not editable.** They are the address. The
  date can change, but only within the same year; another year is refused
  with a message.
- **The description box is replaced by a Body box holding the stored
  HTML.** This is true of every maze, including one made in the form
  yesterday: once saved it is HTML, and nothing turns HTML back into the
  plain text it came from. **(call)** That is worse than "plain text for
  new mazes" sounds, and it is exactly what issue 917 (Markdown) fixes.
- **Upload still works.** Images uploaded during an edit are appended to
  the body as new figures on Save. Existing figures are changed or removed
  by editing the HTML.

The body is printed unescaped on the public page, as it is today for
text from `mazes.json`. That is acceptable because only an admin can
write it. The form itself always escapes it into the textarea.

On Save (POST, CSRF already checked by `prepend.php`):

- Everything is validated on the server, whatever the script did. Any
  problem redisplays the form with what was typed and every problem
  listed. Nothing is written.
- A new maze whose year and slug already exist is refused.
- A new maze is inserted with `last_featured_at` NULL, so it is the next
  maze the daily pick features.
- An edit updates title, body and `created_at` only. It never touches
  `last_featured_at`.
- Then every maze page is written again with its neighbours and the top
  page refreshed: the part of `Maze\Rebuild::run()` after the import,
  pulled out so both use it. All pages, not just three, because that code
  exists, is tested, and 153 small files take no noticeable time.
- Then a redirect (303) to `/admin/mazes/` with a line naming the maze
  and linking its page. **(call)** The line is carried in the query
  string as the maze's id, and the page looks the maze up; no session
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
- For an edit: the Body as typed, then the new figures.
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
  range. A maze dated further ahead than tomorrow can still be saved; it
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
`https://mazes.robnugen.com`, so the local Docker try-out can never
receive the message, and no stub popup is built to pretend. Until badmin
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

### 5. Export, `/admin/mazes/export.php`

A GET that only reads. It sends the whole table as a download named
`mazes.json`, in the file's own format: a list ordered by `created_at`
then `maze_id`, each record `year`, `slug`, `title`, `created`,
`last_featured`, `body_html` in that order, two-space indent, UTF-8
written as itself, slashes not escaped. The aim is that importing today's
`mazes/mazes.json` into an empty table and exporting gives the same bytes
back, so a diff in git shows only real changes. **(call)**
`last_featured` is exported as the table has it, so a restore keeps the
featuring order; that does mean those lines change in every export.

drMazey commits the export from Lemur 13 when Rob hands it over. Nothing
automatic.

## Where the code goes

Left to the builder, with these fixed points:

- New classes go in `classes/Maze/`, one per file. Expect roughly: one
  that reads and writes single mazes in the table, one that validates the
  posted form into either a list of problems or clean values, one that
  builds `body_html`, one that exports, and the page-writing half of
  `Rebuild` on its own.
- Entry scripts in `wwwroot/admin/mazes/` stay thin: check admin, call
  classes, hand a template its variables.
- Templates in `templates/admin/`. Every form carries `$csrf->field()`.
- SQL stays portable so the unit suite can run it on in-memory SQLite, as
  `MazeImporterTest` and `MazeQueueTest` do with `Tests/Unit/MazeTables.php`.
- Unit tests for every class. The existing importer and rebuild tests
  change with the importer's new meaning. No test for the browser script;
  the server-side checks are what is tested.

## Documents to bring up to date

- `docs/superpowers/specs/2026-11-29-maze-site-design.md`: its "the file
  is the truth" passages and "Where it stands".
- `db_schemas/03_mazes/create_mazes.sql`: its opening comment says the
  table is "kept in step with mazes/mazes.json". Correct the comment in
  place. An applied migration is tracked by its path, not its text, so
  changing a comment never re-runs it. Keep semicolons out of the comment.
- `JS_LIBRARIES.md`, `docker/README.md` if the try-out steps change.

## Open, for Rob

1. The importer adds only (see "The mazes file stops being the truth").
2. Editing shows HTML for every maze until issue 917.
3. Not part of this build, but raised on 30 Nov: the job that changes the
   top page already changes it once per UTC day. Cron wakes it every hour
   only because DreamHost's cron keeps US Pacific time with daylight
   saving, so no fixed hour is always just after midnight UTC. Rob has
   said it is meant to be a daily job. Either the cron line becomes one
   run a day (the top page then changes some hours after UTC midnight,
   which hour shifting with daylight saving), or the hourly wake-up stays
   and only its name is misleading.
