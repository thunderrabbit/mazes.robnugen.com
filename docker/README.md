# The maze site on this machine

A copy of the site to look at before anything goes to the server: PHP 8.6
with Apache, and MySQL, in Docker. Nothing here touches DreamHost.

    docker compose up -d --build

Then open <https://localhost:8443/>. The certificate is one the image made
for itself, so the browser warns once; accept it. HTTPS is needed because
the site's session cookie is refused over plain HTTP.

## What is where

- The checkout is mounted read-only. When the container starts,
  `docker/start.sh` copies it to `/home/maze/mazes.robnugen.com` (the
  `/home/<user>/<domain>` shape the framework finds its root by), with
  `wwwroot/` as the web root. Maze pages the site writes stay in that copy
  and never reach the checkout.
- After changing code: `docker compose restart web`. The copy is made again;
  the database, the generated maze pages and the top page are kept.
- `docker/site_config.php` is the copy's config: `domain_name` is
  `localhost:8443` (it must equal the host the browser sends, port
  included), registration is open, the title is "Barefoot Rob's Maze Site".
  Its database password guards only the throwaway database here.

## First run

1. Open <https://localhost:8443/>. The first visit makes the framework's
   tables and sends you to the register page.
2. Get the setup token and register the admin with it (a password of 15
   characters or more):

       docker compose logs web | grep 'Setup token'

3. Log in, go to **Admin**, and apply the pending migrations
   (`02_devices` and `03_mazes`).
4. **Admin → Mazes → Rebuild mazes.** It should say 152 added and 152 pages
   written. The top page is now the first maze, *Hello world!*.

## The hourly job

    docker compose exec -u www-data web php /home/maze/mazes.robnugen.com/scripts/feature_today.php

It prints `top page is /2011/hello-world/`, and the same again however often
it runs that UTC day.

To see the next day without waiting, move today's maze back a day and run the
job again. The script has no clock option on purpose.

    docker compose exec db mysql -umazes -plocal-try-out-only mazes \
        -e "UPDATE mazes SET last_featured_at = last_featured_at - INTERVAL 1 DAY
            ORDER BY last_featured_at DESC LIMIT 1"

The top page becomes `/2011/arrow-to-arrow-impossible/`.

## Things to check

- `/2012/trianglish/` shows the maze; prev and next walk the ring.
- `/2014/mazes-for-stellar/` is a 404: that post was dropped.
- `curl -k -sI https://localhost:8443/2012/trianglish/` shows the same
  headers the PHP pages send, and `Cache-Control: no-cache`.
- `curl -k -sI https://localhost:8443/wp-content/uploads/2012/07/trianglish.jpg`
  is a 301 to the image on b.robnugen.com.
- Print preview of a maze page shows the maze alone.

## Starting over

    docker compose down -v

removes the database and the copy, token and all.
