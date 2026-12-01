# The maze site: a maze a day, static pages

Talked through with Rob on 29 Nov 2026. This is Part 2 of
`2026-11-28-maze-images-and-site-rebuild-design.md`; read that first for
where the images and posts are.

Lines marked **(call)** are drMazey's choices, not things Rob said.
Rob can overturn any of them.

**Changed on 30 Nov 2026** (`2026-11-30-new-maze-form-design.md`): the
`mazes` table is now the only copy of the mazes. `mazes/mazes.json`, the
importer, `scripts/clean_posts.py` and the Docker try-out are gone. The 152
mazes are a migration in `db_schemas/01_mazes/`, applied without an admin,
and "Rebuild mazes" only writes the pages again from the table. Where this
document says the file is the truth, or describes the try-out, it is
describing what was built first.

## Why

A Maze A Week was a WordPress blog: 153 posts from 2011 to 2015, almost
all one maze image and a sentence or two. Rob is not drawing new mazes
soon. He wants the mazes on his own framework, looking alive: a different
maze on the top page each day, and a way to walk through all of them.

Behind it is a book. Greg Bright's maze book inspired Rob as a child:
large pages of soft newsprint you can draw on. Rob wants to make his own
some day, laid out in LaTeX. So the mazes are for drawing on, and the
site is, later, where people hear about the book.

## Goals

- 152 of the 153 posts at their WordPress addresses, `/<yyyy>/<slug>/`.
- The top page shows the maze of the day.
- Prev and next on every maze, in feature order.
- Every public page is a static file. No visitor's page load runs PHP or
  touches the database.
- A maze prints as the maze alone, to solve with a pencil. **(call)**

## Not goals (this project)

- An index of all mazes, year pages, search.
- Ratings, the book sign-up, visitor-made mazes. See "Later".
- Comments and share buttons from WordPress. **(call)**
- `/2014/mazes-for-stellar/`. It is a 2014 tweet with no maze; Rob
  dropped it. Its address answers 404.
- Sending email from the server. Rob is 99% sure he never will; email
  addresses will be collected by a third party.
- The name "A Maze A Week". The working title is "Barefoot Rob's Maze
  Site", held in the existing `site_title` setting.

## Must not happen

- A maze skipped: the queue moves only when a maze is actually put on
  the top page.
- Two different mazes of the day on one UTC day.
- A post's image silently missing: the import stops and says which.

## The maze of the day

- Every maze has a "last featured" time. For the 152 existing mazes it
  starts as the post's create date. A maze added later has never been
  featured.
- A daily job picks the next maze: a never-featured one first; otherwise
  the one featured longest ago. Ties go to the earlier create time, then
  the lower id. Its "last featured" becomes now, and the top page
  becomes a copy of that maze's page.
- The day is the UTC day. A second run on the same UTC day changes
  nothing.
- Looking at a maze never features it. Nothing a visitor does changes
  anything.

Rob's first version picked the maze on the first page load of the day,
so a day nobody visited skipped no maze. He replaced it with the daily
job so the top page can be static too. The no-skip rule survives in a
new form: if the job does not run on some day, no maze is skipped, and
the top page keeps yesterday's.

**(call)** The queue stays in the database, not worked out from the date
alone (day number modulo 152). Arithmetic on the date would jump to an
unrelated maze whenever one is added, and would skip mazes after a
missed day.

**(call)** The job runs hourly from the DreamHost account's crontab.
DreamHost's cron keeps US Pacific time with daylight saving, so no
single daily hour is always just after midnight UTC; an hourly run that
does nothing 23 times out of 24 is.

## Prev and next

Feature order is a ring: mazes by "last featured", oldest first, then
the never-featured ones (create time, then id), then round to the start.

Featuring a maze moves it from the front of the line to the back, which
only rotates the ring. So a maze's neighbours change only when a maze is
added or removed. The ring of maze pages is generated once, and again
only when mazes are added, removed or edited.

The top page is a literal copy of today's maze page. Its **next** goes
to the maze due tomorrow and its **prev** to yesterday's, both maze
pages; neither leads back to `/`. Rob is happy for anyone to see
tomorrow's maze early.

## What a page shows

```
Barefoot Rob's Maze Site                       Profile
------------------------------------------------------
trianglish                              17 July 2012

Travel from dot to dot between black lines.

        +--------------------------+
        |        maze image        |
        +--------------------------+
              from dot to dot

<- prev                                        next ->
```

- Title, date, text and captions come from the post.
- Images use the `_1000` file from b.robnugen.com, at a size the page
  sets, linked to the original. A post with several shows them all, in
  the post's order.
- The menu is one link, **Profile**, the same for everyone (Rob). It
  goes to `/profile/`, which is PHP and knows who is looking. Today a
  logged-out visitor is sent from there to `/login/`; the login page
  gains a link to register. **(call)**
- Printing gives the maze image alone, filling the paper. **(call)**

## Approaches

- A. Every page from the database through PHP. Simplest to build, and
  ratings later are an ordinary form. Every view costs PHP and a query.
- B. Posts as files in git, feature times in the database. Text is easy
  to edit, but prev and next need both, the two can drift, and ratings
  would need a maze table anyway.
- C. The database is the source; maze pages are generated as static
  files; the top page stays PHP and picks the maze on the first load of
  the day. This is how db.marbletrack3.com works
  (`wwwroot/admin/scripts/generate_static_site.php` there).
- **D (Rob's choice). C, with the top page static too.** A daily job
  picks the maze and copies its page over the top page. Nothing public
  runs PHP, and nothing is written on a page load. The cost comes later:
  a static page cannot know who is looking, so ratings will need
  JavaScript.

## How D is built

- **Tables.** `mazes`: `maze_id`, year, slug, title, body HTML, create
  time, "last featured" time (null for never). Primary key names are
  unique across the project. **(call)** The body is one column of
  cleaned HTML with its images in place; there is no images table until
  something needs one.
- **The posts file.** Rob: put the saved posts in git, then parse the
  file down to the values the database holds. drMazey reads that as two
  commits. First `image_work/wp_api/posts.json` and `media.json` go in
  as fetched, so history keeps what WordPress said. Then the posts file
  is rewritten to one clean record per maze (year, slug, title, create
  date, cleaned body) and `media.json` is removed. The clean file is
  what a person reads and edits; the SQL is made from it.
- **Cleaning**, done by the script that parses the file down:
  - drops the Stellar post;
  - drops the share buttons, scripts and WordPress wrappers, keeping
    paragraphs, links, quotes, emphasis, tables and captions;
  - points each image at its b.rn `_1000` file and its link at the
    original, by the name in `images/chosen_names.tsv` (for the two
    ellipses files, `_white`);
  - finds each image through its WordPress attachment (`wp-image-N`
    against `media.json`), not through the file name in the post, since
    a dozen posts show a resized `.jpg` of a `.jpeg` or a renamed file;
  - turns the "spoiler" in `/2014/swirly-waves-the-making-of/` (19
    images) into something that opens without a plugin, such as
    `<details>`;
  - repairs the stray `Â` characters the old posts carry;
  - stops, naming the post, if an image still has no chosen name. Seven
    files are gone from WordPress and one image is deliberately left
    out; see the Part 1 design.
- **Three posts link to a file that is gone or renamed.** Rob
  confirmed: each uses the image he already named for that post, and
  the old address redirects to it:
  - `/2014/square-business-card-1/` shows
    `www.mazes.robnugen.com-tighter-curves.png` (gone); use image 101,
    `2014_aug_5_square_business_card_1`.
  - `/2011/arrowed-triangles/` links `arrowed_triangles.png`; use image
    37, `2011_aug_16_arrowed_triangles`.
  - `/2011/duplic8-spirals/` links `duplic8-spirals.jpeg`; use image 11,
    `2011_may_3_duplic8_spirals`.
- **Words Rob changed.** The cleaning applies these, from a short list
  kept beside the script so each is on record:
  - `/2011/hello-world/`, the first maze featured: "Watch this space for
    a maze each week!" becomes "Come back for new mazes regularly!"
  Every other post keeps its words unless Rob adds to the list.
- **Dates.** **(call)** The saved posts carry only WordPress's local
  `date`, in an unknown zone, and 91 of 153 are stamped just after
  midnight. Store it as saved and show that day; do not convert. The
  feature order is the same either way. Only "last featured" times
  written from now on are true UTC.
- **Into the database.** A migration in `db_schemas/03_mazes/` makes
  the table. The mazes themselves are not SQL: the framework's migration
  runner splits a file on semicolons, and maze text is full of them. One
  admin button, **Rebuild mazes**, a POST with the CSRF token, reads the
  clean file and makes the table match it: new mazes added, changed
  words updated, mazes no longer in the file removed. It never changes
  an existing maze's "last featured". So fixing a typo is: edit the
  clean file, deploy, press the button.
- **Generating the ring.** The same button then writes every maze to
  `wwwroot/<yyyy>/<slug>/index.html` through the normal templates,
  removes pages for mazes that no longer exist, and refreshes the top
  page. Those folders and `wwwroot/index.html` are gitignored, as on the
  marble track, so a deploy leaves them alone.
- **The daily job.** A command-line PHP script, run from cron, that
  picks today's maze if the UTC day has none and copies its page to
  `wwwroot/index.html`. The admin's rebuild does the same pick if the
  day has none, so the first rebuild shows a maze at once. No visitor's
  request can advance the queue.
- **Caching.** Static pages are sent with `Cache-Control: no-cache`, so
  a browser checks for the new top page each day.
- **`wwwroot/index.php`** today shows the framework's welcome page. The
  static top page replaces it. **(call)** Someone who logs in lands on
  `/profile/`.
- **Headers.** Static files never run `prepend.php`, so `.htaccess`
  sends the same headers `Security\Headers` does. A test should hold the
  two together.
- **Old image addresses.** **(call)** `/wp-content/uploads/<path>` for
  each original redirects to its b.rn file, generated from
  `chosen_names.tsv`. WordPress's resized files, feeds, category and tag
  pages answer 404.
- **Tests.** Unit tests, on in-memory SQLite, for picking the maze of
  the day (same day, new day, missed days, never-featured first, ties)
  and for the ring; and for the cleaning. The picker takes its clock as
  a parameter.

## Trying it out without a server

There is no test host: Rob leans toward replacing WordPress where it
stands. So everything is built and checked here first.

**(call)** A local Docker setup (PHP with Apache, and MySQL) mounts the
checkout at a `/home/<user>/<domain>` path, because the framework finds
its root from that shape. In it: the migration is applied from the admin
dashboard, the ring is generated, the daily job is run across several
pretend days, and Rob looks at real pages, the headers, the redirects
and a printed maze. The site needs PHP 8.6; if no 8.6 image with the
needed extensions exists yet, say so to Rob before settling for less.

## Replacing WordPress in place

Rob, 29 Nov 2026: no need to keep the old site up. The DreamHost user is
`amazeaweek` and the site is served from
`/home/amazeaweek/mazes.robnugen.com`. As soon as the new site is ready
he points the web root at `/home/amazeaweek/mazes.robnugen.com/wwwroot`
and wipes WordPress. Every step on the server is still done with him.

Flipping first is also what keeps it safe: once the web root is
`wwwroot/`, nothing in the folder above it (`.git/`, `site_config.php`,
`bootstrap_token.txt`) can be fetched. So no project file goes into that
folder while it is still the web root.

1. Rob flips the web root to `wwwroot` and clears out WordPress. Whether
   to keep a copy of its files and database first is his call; the posts
   and images this site needs are already saved.
2. Code arrives **by git**, in that folder, as the template's CLAUDE.md
   and the `setup-this-new-site` skill prescribe (`git init`, fetch,
   `checkout -f`). Git for the tracked code so later deploys are one
   command; scp for what git ignores.
3. `site_config.php` goes up by scp, with `'allow_registration' =>
   true` and a `domain_name` equal to the host visitors use (old links
   say `www.mazes.robnugen.com`). The database is one Rob names.
4. `bootstrap_token.txt` goes up; Rob registers the admin; the
   migrations are applied; the ring is generated; the cron line is
   installed.
5. Check every maze address, the old image redirects and the headers
   over HTTP.

The site shows nothing useful between steps 1 and 4. Rob accepts that.

**Remotes.** In this checkout `origin` is the template
(`new-DH-user-site`) and `gorigin` is `thunderrabbit/mazes.robnugen.com`.
`deploy_to_dh.sh` pushes to `origin`. Before any deploy the remotes are
renamed or the script changed so the maze site is never pushed to the
template. Ask Rob which.

## Order of work

1. A BEGIN bubble on `mazes-on-fresh-upstream`.
2. The posts file, raw then parsed down; tables and migration; the
   picker; templates; the generator; the daily job; headers and
   redirects; the local Docker setup.
3. Rob looks at the site locally.
4. Step vi of the Part 1 design: look over the 32 commits on old
   `master` since `64cb457` and tell Rob which, if any, serve this
   design. Most were for a different approach.
5. Replacing WordPress in place, as above. Its first config step is
   `'allow_registration' => true` (mg issue 915).

## Open, for Rob

Nothing blocks the build. The cutover details above wait for that day.

## Left to the builder

- Class and file names, the exact columns.
- Whether the cleaning script is PHP or Python, and the clean file's
  format.
- The look: fonts, colours, widths. Start plain; Rob reacts to a real
  page.
- How `www` and no-`www` and a missing trailing slash are tidied.

## Later

- **Project 2:** visitor accounts rate mazes; `/profile/ratings` could
  list a visitor's own ratings (Rob, freestyling); a book sign-up
  through a third party. Ratings on static pages need JavaScript and a
  small PHP endpoint.
- **Project 3, a wild idea, not a commitment:** logged-in visitors make
  mazes, checked for naughtiness by an AI and then a person.

## Where it stands (29 Nov 2026, 22:07 ACDT)

Later than this section: the site was deployed, and on 30 Nov 2026 the
mazes file and the try-out were removed. See the note at the top and
"Where it stands" in `2026-11-30-new-maze-form-design.md`.

Built, on branch `add-mazes` (cut from `maze-site`, opened by "BEGIN adding
mazes"). Not deployed. Every task of the plan up to the local try-out is
done; the unit suite, phpcs and PHPStan pass.

Already true on the server before this branch: the web root is `wwwroot`,
the site is installed by git, PHP is 8.6, registration is open.

What differs from this design and the plan, all drMazey's calls:

- **One address is in Japanese.** `/2015/七夕-2015/` was a WordPress post.
  A slug may therefore be lower-case letters and digits of any script, with
  hyphens. Dots and slashes are still refused, which is what keeps a slug
  from naming another folder.
- **Ten posts had a "spoiler", not one.** Each became a `<details>`. The
  making-of post says "20 steps how this was made"; the February 2014 post,
  whose own box said "Solution", says "Solution"; the other eight say
  "Spoiler", the plugin's own word. Rob may want other words: they are in
  `SPOILER_SUMMARY_BY_SLUG` in `scripts/clean_posts.py`, though the posts
  as fetched are now only in git history (`134b609`).
- **No tables survive.** Every table in the posts was the spoiler plugin's
  own frame.
- **An image with no alt text gets the maze's title** as its alt.
- **`wwwroot/index.html` is no longer tracked.** The hand-written top page
  stays on the server until a deploy removes it; from then until the first
  "Rebuild mazes", `/` passes visitors on to `/profile/`.
- **The local try-out copies the checkout** into the container when it
  starts instead of mounting it writable, so the pages the site writes
  never land in the checkout. `docker/README.md` has the steps.
- **Static pages say `charset=UTF-8`** in their Content-Type.
- The mazes file is `mazes/mazes.json`; the cleaning script is Python.

Left for the server, each with Rob: deploy; apply `02_devices` and
`03_mazes` from the dashboard; press **Rebuild mazes**; install the cron
line that is in the header of `scripts/feature_today.php`.

### The 32 commits on old `master` since `64cb457` (step vi)

None is carried over. Each was read with `git show --stat`.

| Commits | What they did | Serves this design? |
|---|---|---|
| `99347a5`, `cbb61c0` | `.gitignore` lines | No: the template's `.gitignore` covers them. |
| `769fa13` | Removed the template's sample schema | No: upstream removed it. |
| `55896b3`, `c71a374`, `b98ac35` | A `mazes` table in `02_mazes`, auto-applied | No: the table here is keyed by year and slug with a "last featured" time, in `03_mazes`. |
| `ad12a66` | A URL note in `ConfigSample.php` | No: that file is gone upstream. |
| `10c3707`, `28dfc3a`, `da3837a`, `a7d014e` | Scripts reading the WordPress export | No: the export is 11 posts short. The posts came from the live site's API. |
| `6865f8b`, `702d6b9`, `b0ceccf`, `4072c0e`, `e4a972f`, `5f81eeb` | A `Mazes` class, two templates and routing in `index.php`, every page through PHP | No: approach A. Pages here are static files. |
| `58a3074` | Agent skills for deploying | No: `deploy_mazes_to_dh.sh` and the `setup-this-new-site` skill do that. |
| `de40885`, `a1db864`, `fca018c`, `f3dc907`, `0ef937b`, `f9b8a8b`, `4a9833f` | The WordPress export, trimmed by hand | No: same reason as the scripts. |
| `7ad67ba`, `45d2401` | `extract_maze.php` and one hand-made page under `wwwroot/mazes/` | No: different addresses, and pages are generated. |
| `f807a0c` | A marker file for the February work | No. |
| `5edcefd`, `c28414a`, `ec404f7` | Image migration scripts, one more hand-made page | No: the images were renamed and uploaded in Part 1. |
| `0090ef7` | Rob's README note of 12 Feb 2026 | No: it describes where the February attempt stopped. |
