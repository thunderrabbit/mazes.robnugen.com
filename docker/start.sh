#!/bin/sh
# Copies the checkout (mounted read-only at /src) to where the site expects to
# live, owned by the web server so "Rebuild mazes" can write its pages there.
# Nothing the site writes reaches the checkout. After a code change, run
# `docker compose restart web`: the copy is made again, and the generated maze
# pages and the top page are kept.
set -e

SITE=/home/maze/mazes.robnugen.com
mkdir -p "$SITE"

tar -C /src -cf - \
    --exclude=./.git --exclude=./vendor --exclude=./image_work --exclude=./Tests \
    --exclude=./site_config.php --exclude=./bootstrap_token.txt \
    --exclude=./.drmazey_login --exclude=./.lemur13-agent --exclude=./.claude \
    --exclude='./wwwroot/index.html' --exclude='./wwwroot/[12][0-9][0-9][0-9]' \
    . | tar -C "$SITE" -xf -

cp /src/docker/site_config.php "$SITE/site_config.php"

# A token for registering the first admin. The site deletes it once used, and
# it is only made while the marker says no admin has been set up here.
if [ ! -f "$SITE/.token-made" ]; then
    php -r 'echo bin2hex(random_bytes(16));' > "$SITE/bootstrap_token.txt"
    touch "$SITE/.token-made"
    echo "Setup token for the first admin: $(cat "$SITE/bootstrap_token.txt")"
fi

chown -R www-data:www-data "$SITE"
exec apache2-foreground
