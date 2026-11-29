# A Maze A Week: images and site rebuild

Agreed with Rob on 28 Nov 2026.

## Why

A Maze A Week is a WordPress blog (142 posts, 2011 to 2015) now served at
www.mazes.robnugen.com. Rob wants it rebuilt on the new-DH-user-site
framework, with its images on b.robnugen.com in the sizes that site uses.
The February 2026 attempt stopped because the image names on b.rn did not
match the names the posts use.

## Goals

- Every maze image on b.robnugen.com under a name Rob chose, with the
  `_1000` and `thumbs/` copies b.rn's other folders have.
- The site rebuilt on today's `origin/master`, so it carries every upstream
  security fix.
- Only the February work that serves the new site is carried over.

## Not goals

- Keeping WordPress's resized files (`-741x1024` and the like).
- Keeping the February commit history.
- Touching `art/mazes/2019`, which is not part of the blog.

## Must not happen

- A file deleted from b.rn before its replacement is checked over HTTP.
- A name picked for Rob.

## Approaches to the names

- A: make names by rule from the WordPress file names. Mechanical, loses
  Rob's hand-picked names.
- B: keep b.rn's names where the bytes match, rule-made names for the rest.
- C: keep WordPress's names exactly, as the README suggested.
- **D (Rob's choice): list every image with every name it has had, show
  them to Rob, and Rob picks each name.**

## Part 1: images

1. Inventory. WordPress originals come over HTTPS from the paths in the
   export; the WordPress files are not under the `mazes` ssh user. b.rn's
   copy comes by rsync. Both land in `image_work/` (ignored).
2. `scripts/image_inventory.py` groups files into images. Files merge when
   their bytes match, when every pixel matches, or when one is a `_1000`
   copy. Look-alikes are only flagged: the closest look-alikes are a maze
   and its solution.
3. `images/master_list.tsv` is the master list: one row per file, numbered
   by image, with where it is, its size, checksum, posts and names.
4. `image_work/review/index.html` shows each image with its names. Rob
   picks one, types another, or leaves the image out, and saves
   `chosen_names.tsv`.
5. Deploy, after Rob's choices: originals to b.rn under the chosen names,
   `_1000` and `thumbs/` made with badmin's `Image\Nails`, every URL checked
   over HTTP, then old files removed with Rob's OK. Check first what `Nails`
   does to an image already under 1000px.

## Part 2: code

- iv. Decide what the site looks like: home page, one maze, year listing,
  and whether pages are static files or come from the database. Rob
  approves before code.
- v. Work on a branch from `origin/master` (`mazes-on-fresh-upstream`). Old
  `master` stays as the reference; what `master` becomes is Rob's.
- vi. Review each of the 32 commits on old `master` since the fork
  (`64cb457`). Against carrying one over: upstream already did it, or it
  does not serve the plan from iv. For: it serves that plan.

## Left to the builder

- The directory layout under `art/mazes/` (by year, as now, unless iv says
  otherwise).
- Where the `Nails` runner lives (a `bin/` script in badmin, or run locally
  and upload).

## Where it stands (29 Nov 2026, 06:50 ACDT)

Done: steps 1 to 4 of Part 1. Rob is part-way through choosing names.

- Rob's first naming rule was `snake_case_d_mmm_yyyy`, and the review page
  still suggests that. It was replaced the same day; see "Names" below.
- His saved choices at that time: `~/Downloads/chosen_names.tsv`, 178 of 191
  named when last read. That file is numbered by the first numbering
  (`images/first_numbering.tsv`); files saved from now on also carry a
  stable `id` column. The browser keeps the choices too.
- The export in old `master` is 11 posts short of the live site (142 of
  153). The inventory now also reads `image_work/wp_api/posts.json` and
  `media.json`, fetched from `/wp-json/wp/v2/posts` and `/media` on
  www.mazes.robnugen.com. Use the live site, not the export, as the list
  of posts when building the new site.
- With those, no image is "b.rn only" any more: all ten were posts the
  export had lost. File dates on b.rn are all the Feb 2026 upload, so the
  dates come from the posts.
- Two b.rn files are saved error pages: `2011/arrowed-triangles.png` and
  `2011/duplic8-spirals.jpeg`.
- Gone from WordPress though still listed there: `2012/04/stacked-loops.png`,
  `stacked-loops1.png`, `stacked-loops2.png`, `2012/06/whistler.jpg`,
  `2011/04/first-cube.png`, `first-cube1.jpg`,
  `2014/06/www.mazes.robnugen.com-tighter-curves.png`.
- `image_work/` is not in git. To rebuild it: fetch the uploads the media
  list names into `image_work/wp/`, rsync `b.rn:b.robnugen.com/art/mazes/`
  (without `2019`) into `image_work/brn/`, copy the export from old
  `master` to `image_work/export.xml`, then run
  `python3 scripts/image_inventory.py`.

Names (29 Nov 2026, 08:00 ACDT):

- The rule is `yyyy_mmm_d_snake_case_name` (`2011_apr_12_haystack`). The
  date goes first so a year never sits next to the `_1000` suffix. The
  month is three letters so nobody reads `04_08` as 4 August. The date is
  the day the maze was first posted, except five files whose own name
  carried the day it was drawn (images 1, 92, 93, 98, 138).
- The year folder is the year in the file name, always. Only image 1
  moves: drawn in 2010, posted in 2011, so it goes to a new `2010/`.
- Old b.rn names keep working by `Redirect 301` lines in an `.htaccess`,
  not by hardlinks: Rob does not want two names for one file on disk. He
  will watch the logs and drop the redirects if nothing asks for the old
  names in a year or so. The pairs are every b.rn file in the `brn_files`
  column against its new name, plus the two saved error pages, which
  redirect to images 37 and 11.

- Rob's choices are in `images/chosen_names.tsv`, keyed by the stable
  `id` column. Every image is named and kept but one: image 153
  (`2015/01/04-turn-off-solution-lines.png`) is left out (`keep` is `no`).
  It is the uncoloured draft of image 154, was never on b.rn, and the
  post's text does not use it.
- Image 136 is two files on purpose, so the list has 192 rows. The
  inventory merged them because they match on white, but one has a solid
  white background (`2014_oct_14_ellipses_with_ribbons_white`) and the
  other a transparent one (`2014_oct_14_ellipses_with_ribbons_transparent`).
  The website uses the white one.
- Image 10's second b.rn file is only an old `_1000` copy; it is not
  carried over.

Built locally (29 Nov 2026, 08:40 ACDT):

- `scripts/build_image_tree.php` made `image_work/deploy/`: 191 originals
  (byte-for-byte WordPress's), 191 `_1000` copies, 191 thumbs, a
  `manifest.tsv`, and the `htaccess` of 152 redirects. The same pairs are
  in `images/old_names.tsv`. It runs badmin's `Image\Nails` in the image
  from `scripts/nails-php.Dockerfile`, because no other PHP on Lemur 13
  has a GD that writes JPEG.
- `Nails` re-saves even an image it does not shrink, and keeps only the
  first frame of a GIF. So, with Rob's OK, the 17 images that already fit
  1000x1000 and the 2 animated GIFs get a plain copy as their `_1000`.
- Found: 74 of the 172 resized `_1000` files are bigger in bytes than
  their originals. Line-art PNGs with a few colours compress very well at
  full size and badly once resampled to full colour. Rob: leave them as
  built for now. It is strange that a `_1000` heavier than its original
  is not a plain copy, but the rule for when to copy is not decided
  (bytes only? and then what does `_1000` promise about width?). Settle
  it with the `Nails` rethink, then remake these from the originals.
  `manifest.tsv` lists every file's bytes, so the 74 are easy to find.
- All 61 JPEG originals are stored upright (EXIF orientation 1 or no
  tag); the build stops if one is not. Rob always wants a JPEG's
  rotation put into its pixels and the tag dropped. badmin does that in
  `Image\Orientation`, before `Nails`, not in it.
- b.rn has no `.htaccess` under `art/`; the root one only forces HTTPS.
  None of `2011`, `2012`, `2014`, `2015` has a `thumbs/`. The build adds
  `2010/` and `2013/`.
- Rob wants to rethink `Nails` later (no pointless re-saves, perhaps
  sizes made on request and cached, as MediaWiki does). That is a badmin
  project and does not block this deploy: only the originals' names are
  permanent, and every other file can be made again from them.

On b.rn (29 Nov 2026, 08:45 ACDT):

- Uploaded `image_work/deploy/art/mazes/` adding only: 573 files, none
  overwritten, none deleted. Every one was then fetched from
  https://b.robnugen.com/ and matched the local file byte for byte, with
  the right content type.
- Installed `art/mazes/.htaccess` (the built `htaccess`). All 152 old URLs
  answer 301 to their new name, and each target is a 200 image.
  `art/mazes/2019` is untouched and still answers 200.
- Logs before the change: b.rn keeps about a week (21 Nov 01:31 PST to
  28 Nov 14:16 PST, 68,427 requests). Not one request for anything under
  `mazes` except this deploy's own checks.
- The 152 old files were removed with Rob's OK (29 Nov 2026, 08:50 ACDT),
  after checking the copy in `image_work/brn/` matched each one. b.rn's
  `art/mazes/` now holds exactly the 573 built files, the `.htaccess`
  and the untouched `2019/`. All 152 redirects still answer 301.
- Part 1 is done, apart from the watch below.

Watching the old names (installed on b.rn 29 Nov 2026, 09:01 ACDT):

- Rob wants to know, only out of curiosity, whether anyone asks for an
  old name over the next year, at no cost in bandwidth or local storage.
- `~/old_maze_name_hits.py` on b.rn (a copy of
  `scripts/old_maze_name_hits.py`) runs from that account's crontab at
  03:17 server time each day. It reads each finished day's log once and
  keeps a tally of at most 152 rows in `~/old_maze_name_hits.tsv`; there
  is no file until the first hit. `~/old_maze_name_hits.done` started at
  `2026-11-28`, so this deploy's own 304 checks are not counted.
- To look: `ssh b.rn cat old_maze_name_hits.tsv`.
- Around Nov 2027: if the tally is empty, the `Redirect` lines can go,
  and so can the script and its cron line.
- Rob asked for an mg issue to check this in a year. drMazey has no mg
  access (every endpoint answers 403), so the request went to Boss Claude
  as jikan inbox message 2989 on 29 Nov 2026. He filed it the same day:
  mg issue 914, https://mg.robnugen.com/issues/view.php?issue_id=914.
  Further mg issues still go through him until Rob decides on access.

## Part 1 is finished. Start here after a clear.

- Images for the new site are at
  `https://b.robnugen.com/art/mazes/<yyyy>/<name>.<ext>`, with
  `<name>_1000.<ext>` beside each and `thumbs/<name>.<ext>` below.
  `images/chosen_names.tsv` maps each WordPress file (the `id` column,
  `wp:<path under wp-content/uploads>`) to its name; `keep` is `no` for
  the one image left out. For the two ellipses files, pages use the
  `_white` one.
- A `_1000` is not always 1000px or smaller in bytes: see "Built
  locally" above. Pages should set the display size themselves.
- Posts come from the live site's API, saved in
  `image_work/wp_api/posts.json` (153 posts), not from the old export.
- `image_work/` is not in git and is the only copy of the fetched
  WordPress originals, the old b.rn files and the built tree.

Next:

1. Part 2, starting with iv: decide what the site looks like before any
   code. Open question put to Rob and not yet answered: what should
   someone do when they land on the new site?
2. Then v and vi as written above.
