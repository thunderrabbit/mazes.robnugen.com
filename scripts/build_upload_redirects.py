#!/usr/bin/env python3
"""Write the old-image redirects into wwwroot/.htaccess.

    python3 -I scripts/build_upload_redirects.py

Every image Rob kept (images/chosen_names.tsv, keep = yes) had an address
under /wp-content/uploads/ when this was a WordPress blog. Each gets a
"Redirect 301" to the same image on b.robnugen.com. Only the lines between
"# BEGIN old uploads" and "# END old uploads" are rewritten.
"""

from __future__ import annotations

import csv
import os
import sys

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
NAMES = os.path.join(ROOT, "images", "chosen_names.tsv")
HTACCESS = os.path.join(ROOT, "wwwroot", ".htaccess")
BEGIN = "# BEGIN old uploads"
END = "# END old uploads"
IMAGE_HOST = "https://b.robnugen.com/art/mazes"

# Rob, 29 Nov 2026: three posts linked a file that is gone from WordPress or
# was renamed. The old address goes to the image he named for that post.
# The same table was in scripts/clean_posts.py, which made the mazes file and
# went with it on 30 Nov 2026.
CONFIRMED_SUBSTITUTIONS = {
    "2014/06/www.mazes.robnugen.com-tighter-curves.png": 101,
    "2011/08/arrowed_triangles.png": 37,
    "2011/04/duplic8-spirals.jpeg": 11,
}


def redirects(rows: list[dict]) -> list[str]:
    target_of_number: dict[int, list[str]] = {}
    pairs: dict[str, str] = {}
    for row in rows:
        if row["keep"] != "yes":
            continue
        name = row["chosen_name"]
        # The image kept its WordPress extension when it was renamed.
        extension = row["wordpress_files"].rsplit(".", 1)[1]
        target = f"{IMAGE_HOST}/{name[:4]}/{name}.{extension}"
        pairs[row["wordpress_files"]] = target
        target_of_number.setdefault(int(row["image"]), []).append(target)
    for path, number in CONFIRMED_SUBSTITUTIONS.items():
        targets = target_of_number.get(number, [])
        if len(targets) != 1:
            raise SystemExit(f"image {number} is not one kept image")
        pairs[path] = targets[0]
    lines = []
    for path in sorted(pairs):
        if '"' in path or " " in path:
            raise SystemExit(f"cannot write a redirect for {path!r}")
        lines.append(f'Redirect 301 "/wp-content/uploads/{path}" "{pairs[path]}"')
    return lines


def main() -> int:
    with open(NAMES, encoding="utf-8", newline="") as handle:
        rows = list(csv.DictReader(handle, delimiter="\t", quoting=csv.QUOTE_NONE))
    with open(HTACCESS, encoding="utf-8") as handle:
        text = handle.read()
    if text.count(BEGIN) != 1 or text.count(END) != 1 or text.index(BEGIN) > text.index(END):
        print(f"{HTACCESS} needs one '{BEGIN}' line before one '{END}' line", file=sys.stderr)
        return 1
    lines = redirects(rows)
    before = text[: text.index(BEGIN) + len(BEGIN)]
    after = text[text.index(END):]
    with open(HTACCESS, "w", encoding="utf-8") as handle:
        handle.write(before + "\n" + "\n".join(lines) + "\n" + after)
    print(f"{len(lines)} redirects")
    return 0


if __name__ == "__main__":
    sys.exit(main())
