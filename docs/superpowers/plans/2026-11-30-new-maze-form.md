# New Maze Form Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Rob adds a maze from `/admin/mazes/new.php`, image uploaded through a badmin popup, and it is live when Save returns. The `mazes` table is the only copy of the mazes.

**Architecture:** The 152 mazes move from `mazes/mazes.json` into an automatically applied migration, and the importer goes. `Maze\Rebuild` writes pages from the table only, and the form's Save calls it after inserting one row. Three small classes (the table, the posted form, the body builder) sit behind a thin entry script and one plain script file.

**Tech Stack:** PHP 8.5-parseable, PDO (MySQL live, SQLite in tests), Codeception Unit, plain browser JavaScript.

**Spec:** `docs/superpowers/specs/2026-11-30-new-maze-form-design.md`

## Global Constraints

- Branch `add-new-mazes`, inside the bubble opened by `fe9fd70`. No push, no deploy, no bubble close without Rob.
- Gates before every commit that touches PHP: `~/work/rob/standards-mcp/run-unit.sh .`, `run-phpcs.sh .`, `run-phpstan.sh .` (level 10, no baseline). The pre-commit hook prints Infection survivors; answer each as `CLAUDE.md` says.
- `declare(strict_types=1);`, one class per file, no `global`, no runtime dependencies, lines at most 120 characters.
- Nothing changes state on a GET. CSRF is already enforced in `prepend.php`; every form carries `<?= $csrf->field() ?>`.
- Posted values are `mixed`: check `is_string()` before use. `name[]=x` arrives as an array.
- Class SQL stays portable (runs on SQLite in tests).
- No semicolon anywhere in a migration file except to end a statement: `executeMultipleSQL()` splits on every one, comments included.
- No `Cross-Origin-Opener-Policy` header. The popup is opened without `noopener`.
- Commit subjects at most 50 characters, imperative, body says why, each ends with `Co-Authored-By: Claude Fable 5.2 <noreply@anthropic.com>`. Multiple `-m` flags, never a heredoc.

## Review Focus

1. A browser posts a textarea with `\r\n` line ends: a blank line between paragraphs must still split them (Task 5).
2. A title or caption holding `<`, `&` or `"` must come out escaped in `alt`, `<figcaption>` and the admin pages (Tasks 5, 7).
3. The image lists arriving with different lengths, or as strings instead of arrays, must be a listed problem, not a PHP error (Task 6).
4. Two saves of the same year and slug at once: the second must get the "already exists" problem, not a 500 from the unique key (Task 4, 7).
5. A date that looks right but is not real (`2026-02-30`), and a slug in Japanese, which is allowed (Task 6).

---

### Task 1: The mazes as an automatic migration

**Files:**
- Create: `db_schemas/01_mazes/create_mazes_1_table.sql`, `db_schemas/01_mazes/create_mazes_2_seed.sql`
- Delete: `db_schemas/03_mazes/create_mazes.sql`
- Modify: `wwwroot/admin/mazes/index.php`, `templates/admin/mazes.tpl.php` (drop `$table_missing`), `Tests/Unit/MazeTables.php` (comment names the new file)
- Test: `Tests/Unit/MazeSeedTest.php`

**Interfaces:**
- Produces: the seed's statement shape, one per maze, on one line each:
  `INSERT IGNORE INTO mazes (maze_year, slug, title, body_html, created_at, last_featured_at) VALUES (2011, 'hello-world', X'<hex of title>', X'<hex of body>', '2011-03-29 09:12:15', '2011-03-29 09:12:15');`
  with `NULL` for a null `last_featured`.

- [ ] **Step 1: Write `MazeSeedTest`**, reading the two files from `db_schemas/01_mazes/`:
  - `testTableFileIsOneStatementThatNeverFailsOnAnExistingTable`: one statement after splitting on `;`, containing `CREATE TABLE IF NOT EXISTS`.
  - `testSeedHasOneInsertPerMaze`: 152 statements after `explode(';')`, trim and dropping empties, every one matching the shape above by one anchored regex.
  - `testEveryYearAndSlugCanBeAnAddress`: each year matches `Maze::YEAR_PATTERN`, each slug `Maze::SLUG_PATTERN`, and no year/slug pair repeats.
  - `testTitlesAndBodiesAreUtf8`: `hex2bin` of each is valid UTF-8, each title is non-empty, and the first maze's body starts `<figure class="maze">`.
- [ ] **Step 2: Run it, expect failure** (files missing).
- [ ] **Step 3: Write the table file**: `03_mazes/create_mazes.sql` with `CREATE TABLE IF NOT EXISTS` and a comment that says the table is the only copy of the mazes, written by the admin's new-maze form, and that the seed beside it holds the 152 from WordPress. No semicolon in the comment.
- [ ] **Step 4: Generate the seed** with a throwaway script in the scratchpad (not committed) from `mazes/mazes.json`, in file order. First line a comment saying what it is and why hex.
- [ ] **Step 5: Check it on a throwaway MySQL 8.0** (`docker run --rm -d mysql:8.0`, connection charset utf8mb4): apply both files to an empty database and compare all six columns of all 152 rows with `mazes.json`, byte for byte. Apply the seed again and confirm the row count and a checksum of the table are unchanged. Stop the container.
- [ ] **Step 6: Remove `03_mazes/`**, and the `$table_missing` branch from the admin page and template.
- [ ] **Step 7: Gates, then commit** ("Seed the mazes from an automatic migration").

### Task 2: Rebuild reads only the table

**Files:**
- Modify: `classes/Maze/Rebuild.php`, `classes/Maze/RebuildResult.php`, `wwwroot/admin/mazes/index.php`, `templates/admin/mazes.tpl.php`, `templates/maze/page.tpl.php` (comment), `scripts/build_upload_redirects.py` (comment), `Tests/Unit/MazeRebuildTest.php`
- Delete: `classes/Maze/Importer.php`, `ImportResult.php`, `EBadMazeFile.php`, `Tests/Unit/MazeImporterTest.php`, `mazes/mazes.json`, `mazes/word_changes.tsv`, `scripts/clean_posts.py`, `scripts/test_clean_posts.py`

**Interfaces:**
- Produces: `new Rebuild(Queue $queue, PageRenderer $renderer, StaticSite $site)`, `Rebuild::run(): RebuildResult`, `new RebuildResult(int $pages_written, list<string> $pages_removed, ?string $top_path)`.

- [ ] **Step 1: Rewrite `MazeRebuildTest`** to fill the table with `MazeTables::add()` in place of a JSON file. Keep every test that is about pages (the six from `testWritesEveryMazeAndTheTopPage` to `testNoMazesLeavesTheTopPageAlone`, with "changed words" and "removed maze" done by an UPDATE and a DELETE on the table). Drop `testBadFileWritesNothing`. `testTheRealMazesAllGetAPage` loads the seed: decode each statement's values with the Task 1 regex, insert them, run, and assert 152 pages.
- [ ] **Step 2: Run, expect failure.**
- [ ] **Step 3: Change `Rebuild` and `RebuildResult`** to the interfaces above, and delete the listed files.
- [ ] **Step 4: Admin page**: POST runs `Rebuild::run()` with no file read and no `$refused`. The template's line becomes "Rebuilt. N pages written, N pages removed." and the small print "Writes every maze's page from the table, removes the pages of mazes that are gone and refreshes the top page. It never changes when a maze was last featured."
- [ ] **Step 5: Gates, then two commits**: the code change ("Rebuild maze pages from the table alone"), then the removals of `mazes/` and the two scripts ("Remove the mazes file and what made it").

### Task 3: Remove the Docker try-out

**Files:**
- Delete: `docker/` (five files), `docker-compose.yml`

- [ ] **Step 1:** `docker compose down -v` in the repo (the containers `mazesrobnugencom-web-1` and `-db-1` are running, with volumes `mazesrobnugencom_db` and `_site`), then `git rm` the files.
- [ ] **Step 2:** `grep -rn "docker/\|docker-compose\|localhost:8443"` outside `docs/superpowers/` and `vendor/` finds nothing. Commit ("Remove the Docker try-out").

### Task 4: `Maze\Store`, the table for one maze at a time

**Files:**
- Create: `classes/Maze/Store.php`
- Test: `Tests/Unit/MazeStoreTest.php`

**Interfaces:**
- Produces:
  - `new Store(\PDO $pdo)`
  - `add(int $year, string $slug, string $title, string $body_html, string $created_at): ?int`, the new `maze_id`, or null when that year and slug exist. `last_featured_at` is NULL.
  - `find(int $maze_id): ?Maze`
  - `newestFirst(): list<Maze>`, by `created_at` descending then `maze_id` descending.

- [ ] **Step 1: Tests** on `MazeTables::sqlite()`:
  - `testAddStoresTheMazeNeverFeatured`: add `(2026, 'new-one', 'New one', "<p>x</p>\n", '2026-11-30 00:00:00')`, then the row has those values and `last_featured_at` null, and the returned id finds it.
  - `testAddRefusesAYearAndSlugAlreadyThere`: second add of the same pair returns null and the table has one row. The same slug in another year is added.
  - `testAddRefusesWhenTheKeyCatchesIt`: null also when the row appears between the check and the insert. Prove it by a `Store` on a `\PDO` subclass in the test whose `prepare()` inserts the rival row just before the INSERT statement is prepared.
  - `testFindGivesNullForAnIdNotThere`.
  - `testNewestFirstOrdersByCreateTimeThenId`.
- [ ] **Step 2: Run, expect failure.**
- [ ] **Step 3: Implement.** `add()` checks with a SELECT, inserts, and treats a `\PDOException` whose SQLSTATE is `23000` as "already there".
- [ ] **Step 4: Gates, commit** ("Add Maze\Store to add and read single mazes").

### Task 5: `Maze\BodyHtml`, from what was typed to `body_html`

**Files:**
- Create: `classes/Maze/MazeImage.php`, `classes/Maze/BodyHtml.php`
- Test: `Tests/Unit/MazeBodyHtmlTest.php`

**Interfaces:**
- Produces:
  - `new MazeImage(string $full, string $w1000, int $width, int $height, string $caption)`, all public readonly.
  - `MazeImage::URL_PATTERN = '#\Ahttps://b\.robnugen\.com/art/mazes/[0-9]{4}/[A-Za-z0-9_-]+\.[A-Za-z0-9]+\z#'`
  - `BodyHtml::build(string $title, string $description, list<MazeImage> $images): string`

- [ ] **Step 1: Tests**
  - `testParagraphsSplitOnBlankLines`: `"One\n\nTwo"` gives `"<p>One</p>\n<p>Two</p>\n"`.
  - `testWindowsLineEndsSplitToo`: `"One\r\n\r\nTwo\r\n"` gives the same.
  - `testALineWithOnlySpacesIsABlankLine`, and several blank lines make no empty `<p>`.
  - `testASingleLineBreakStaysInsideTheParagraph`: `"a\nb"` gives `"<p>a\nb</p>\n"`.
  - `testTextIsEscaped`: `'5 < 6 & "so"'` gives `<p>5 &lt; 6 &amp; &quot;so&quot;</p>`.
  - `testFigureMatchesTheExistingShape`: one image with caption `show the ball how to get out!` gives exactly
    `<figure class="maze"><a href="FULL"><img src="W1000" width="677" height="800" alt="CAPTION"></a><figcaption>CAPTION</figcaption></figure>` and a newline, with the real URLs of the first seeded maze.
  - `testNoCaptionUsesTheTitleAsAltAndNoFigcaption`, a caption of only spaces counting as none.
  - `testCaptionAndTitleAreEscapedInTheFigure`.
  - `testImagesFollowTheParagraphsInOrder`, and `testNothingTypedGivesAnEmptyBody` (`''`).
- [ ] **Step 2: Run, expect failure.**
- [ ] **Step 3: Implement.** Escape with `htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8')`; check the seeded bodies use the same entity for `"` and `'` and match them if not.
- [ ] **Step 4: Gates, commit** ("Add Maze\BodyHtml to build a maze's HTML").

### Task 6: `Maze\NewMazeForm`, the posted form checked

**Files:**
- Create: `classes/Maze/NewMazeForm.php`
- Test: `Tests/Unit/MazeNewMazeFormTest.php`

**Interfaces:**
- Consumes: `MazeImage`, `MazeImage::URL_PATTERN`, `BodyHtml::build()`, `Maze::YEAR_PATTERN`, `Maze::SLUG_PATTERN`.
- Produces, all public readonly unless a method:
  - `NewMazeForm::blank(string $today): self` (date set, the rest empty)
  - `NewMazeForm::fromPost(mixed $post): self`
  - `string $title, $slug, $date, $image_name, $description` as typed (title, slug, date and image name trimmed), for redisplay
  - `list<MazeImage> $images`, only those that passed
  - `list<string> $problems`
  - `year(): int`, `createdAt(): string` (`"$date 00:00:00"`), `bodyHtml(): string`. Each throws `\LogicException` when `$problems` is not empty.
- Posted field names: `title`, `slug`, `date`, `image_name`, `description`, `image_full[]`, `image_w1000[]`, `image_width[]`, `image_height[]`, `image_caption[]`.

- [ ] **Step 1: Tests.** A helper `post(array $changes = [])` returns a good post with one image. Exact problem strings:
  - good post: no problems, `year()` 2026 for `2026-11-30`, `createdAt()` `2026-11-30 00:00:00`, `bodyHtml()` equals `BodyHtml::build()` of the same values.
  - no title: `Give the maze a title.` Title of 256 characters: `The title can be at most 255 characters.` 255 Japanese characters pass.
  - slug `Bad Slug` or empty: `The slug must be lower-case letters, digits and hyphens.` `七夕-2015` passes.
  - date `2026-02-30`, `30/11/2026`, empty: `The date must be a real date, as YYYY-MM-DD.` Date `1850-01-01`: `The year must be from 1900 to 2099.`
  - image name `My Maze!`: `The image name can hold only a-z, 0-9, _ and -.` Empty passes.
  - no description and no image: `Give the maze a description or an image.`
  - image lists of different lengths, or a list posted as a string: `The images did not arrive whole. Remove them and upload again.` and `$images` is empty.
  - an image whose `full` is `https://evil.example/x.png`, or `https://b.robnugen.com/art/mazes/2026/a.png"onerror=`, or whose width is `0`, `20001`, `12.5` or `abc`: `Image 1 is not one badmin filed. Remove it and upload again.` and that image is not in `$images`.
  - a field posted as an array (`title[]=x`) reads as empty, with that field's problem.
  - `fromPost('nope')` gives every required-field problem and no error.
  - every problem is listed at once (bad title and bad date give both).
  - `year()` on a form with problems throws `\LogicException`.
- [ ] **Step 2: Run, expect failure.**
- [ ] **Step 3: Implement.** Date check: `DateTimeImmutable::createFromFormat('!Y-m-d', …)` formatted back equals the input. Width and height: `ctype_digit` strings from 1 to 20000. Image name pattern `/\A[a-z0-9_-]*\z/`. Title length by `mb_strlen(…, 'UTF-8')`.
- [ ] **Step 4: Gates, commit** ("Add Maze\NewMazeForm to check a posted maze").

### Task 7: The page and the admin list

**Files:**
- Create: `wwwroot/admin/mazes/new.php`, `templates/admin/maze_new.tpl.php`
- Modify: `wwwroot/admin/mazes/index.php`, `templates/admin/mazes.tpl.php`
- Test: `Tests/Unit/MazeAdminTemplatesTest.php`

**Interfaces:**
- Consumes: `Store`, `NewMazeForm`, `Rebuild::run()`.
- Produces for Task 8, in `maze_new.tpl.php`: form `id="maze-form"`, inputs `id="maze-title"`, `maze-slug`, `maze-date`, `maze-image-name`, button `id="maze-upload"` (`type="button"`), `<p id="maze-upload-note" role="status">`, and `<ul id="maze-images">` whose rows the script builds. A row redisplayed by the server has the same structure the script builds: `<li>` holding a preview `<img>` (of `w1000`, width 120), the four hidden inputs, a caption `<input type="text" name="image_caption[]">` and `<button type="button" class="maze-image-remove">Remove</button>`.

- [ ] **Step 1: Template tests**, rendering through `\View\Template` as `MazeRebuildTest` sets one up:
  - the new-maze template with a `NewMazeForm` holding the title `A "b" <c>` and one image prints the title escaped in the input's value, the image's four hidden fields, each problem in a list, the CSRF field, and a script tag `/js/<SEMVER>/maze-form.js`.
  - the admin template lists mazes in the order given with date (`Y-m-d`), escaped title and `path()` link, has the link to `/admin/mazes/new.php`, and with `$added` set prints `Added <a href="/2026/new-one/">New one</a>.`
- [ ] **Step 2: Run, expect failure.**
- [ ] **Step 3: `new.php`.** Admin check as `index.php`. GET: `NewMazeForm::blank()` with today's date in UTC. POST: `fromPost($_POST)`. With no problems call `Store::add()`. Null adds the problem `A maze is already at /YEAR/SLUG/.` Otherwise `Rebuild::run()`, then `303` to `/admin/mazes/?added=<id>`. With problems, the form again with status 422.
- [ ] **Step 4: `index.php`** reads `added` (digits only) through `Store::find()` and passes `newestFirst()` to the template. A GET still changes nothing.
- [ ] **Step 5: Gates, commit** ("Add the new maze form to the admin").

### Task 8: `maze-form.js`

**Files:**
- Create: `wwwroot/js/maze-form.js`
- Modify: `JS_LIBRARIES.md`

- [ ] **Step 1: Write the script**, one IIFE, no library, constants at the top: `BADMIN_ORIGIN = 'https://badmin.robnugen.com'`, `UPLOAD_URL = BADMIN_ORIGIN + '/upload/'`, `IMAGE_PREFIX = 'https://b.robnugen.com/art/mazes/'`, `IMAGE_URL` the same pattern as `MazeImage::URL_PATTERN`.
  - Slug follows the title until Rob types in the slug box: lower-case, `[^\p{Ll}\p{Lo}\p{N}]+` to one hyphen, hyphens trimmed from both ends, at most 190 characters.
  - Image name follows the slug until Rob types in it: hyphens to underscores when the slug is `[a-z0-9-]+`, empty otherwise.
  - Upload button: empty image name gives the note `Type an image name first.` A date that is not a real `YYYY-MM-DD` from `2000-01-01` to tomorrow in Tokyo gives `badmin files images dated from 2000 to tomorrow. Change the date, or add the image later.` Otherwise `window.open(UPLOAD_URL + '?return=mazes&name=…&date=…', 'maze-upload', 'popup,width=900,height=800')`, the window kept.
  - `message` listener: ignore unless origin, source, `type` and `v` are as the spec lists and `images` is an array. Per entry: all three URLs strings starting with `IMAGE_PREFIX`, `full` and `w1000` matching `IMAGE_URL`, width and height positive safe integers. A failing entry adds to the note `An image came back with an address this form does not accept, and was left out.`
  - Rows built with `createElement`, `textContent`, `setAttribute` and `.value` only. Remove buttons work by one delegated click listener on `#maze-images`, so server-printed rows work too.
- [ ] **Step 2: `node --check wwwroot/js/maze-form.js`** passes (if node is installed), and `grep -n innerHTML` finds nothing.
- [ ] **Step 3: Add the script to `JS_LIBRARIES.md`** in the form the existing entry has. Commit ("Add the upload popup script for the maze form").

### Task 9: Documents

**Files:**
- Modify: `docs/superpowers/specs/2026-11-29-maze-site-design.md`, `README.md`, `CLAUDE.md`, `docs/superpowers/specs/2026-11-30-new-maze-form-design.md`

- [ ] **Step 1:** A dated note at the top of the 29 Nov design, and its "Where it stands", saying the file, the importer and the try-out are gone and pointing here. `README.md` and `CLAUDE.md` wherever they describe adding a maze, `mazes.json` or `03_mazes`. A "Where it stands" at the end of the new-maze design: what is built, what is not checked (the Upload button, until both halves are live), and what deploying does to the live table.
- [ ] **Step 2:** All three gates once more on the finished tree. Commit ("Bring the maze documents up to date").
