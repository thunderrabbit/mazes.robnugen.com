#!/usr/bin/env python3
"""Parse the WordPress posts down to what the maze site keeps.

Run once, by hand, from the repo root:

    python3 -I scripts/clean_posts.py \
        --posts mazes/wordpress/posts.json --media mazes/wordpress/media.json \
        --names images/chosen_names.tsv \
        --manifest image_work/deploy/manifest.tsv \
        --changes mazes/word_changes.tsv --out mazes/mazes.json

It prints one line with the count and exits 0, or names the post and the
image it could not place and exits 1. Nothing is written unless every post
is clean.

Design: docs/superpowers/specs/2026-11-29-maze-site-design.md, "Cleaning".
"""

from __future__ import annotations

import argparse
import csv
import html
import json
import re
import sys
import urllib.parse
from dataclasses import dataclass

from bs4 import BeautifulSoup, NavigableString, Tag
from bs4.dammit import EntitySubstitution
from bs4.formatter import HTMLFormatter

IMAGE_HOST = "https://b.robnugen.com/art/mazes"
UPLOADS = re.compile(r"^https?://[^/]+/wp-content/uploads/(.+)$")
OWN_SITE = re.compile(r"^https?://(?:www\.)?mazes\.robnugen\.com(/.*)?$")
SHARE_BUTTONS = '<div class="addtoany_share_save_container'

# Rob dropped this post: a 2014 tweet with no maze.
DROPPED_SLUGS = {"mazes-for-stellar"}

# Rob, 29 Nov 2026: these three posts point at a file that is gone from
# WordPress or was renamed. Each shows the image he already named for it.
# Upload path the post uses -> image number in chosen_names.tsv.
CONFIRMED_SUBSTITUTIONS = {
    "2014/06/www.mazes.robnugen.com-tighter-curves.png": 101,
    "2011/08/arrowed_triangles.png": 37,
    "2011/04/duplic8-spirals.jpeg": 11,
}

# Image 136 is two files. Rob: the website uses the white one.
SHOWN_INSTEAD = {
    "2014_oct_14_ellipses_with_ribbons_transparent":
        "2014_oct_14_ellipses_with_ribbons_white",
}

# What the plugin's box said -> what the <details> line says. The plugin's
# default title was "Spoiler Inside". Two posts get words of their own.
SPOILER_SUMMARY_BY_SLUG = {
    "swirly-waves-the-making-of": "20 steps how this was made",
    "feb-2014-maze": "Solution",
}
SPOILER_SUMMARY = "Spoiler"

ALLOWED_TAGS = {
    "p", "a", "br", "blockquote", "em", "strong", "table", "tr", "th", "td",
    "figure", "figcaption", "img", "details", "summary",
}
ALLOWED_ATTRIBUTES = {
    "a": ("href",),
    "img": ("src", "width", "height", "alt"),
}
DROPPED_WITH_CONTENTS = {"script", "style"}
BLOCK_TAGS = {"p", "figure", "blockquote", "table", "details"}

# UTF-8 that was once read as Windows-1252 and saved again: "\u00c2" before a
# no-break space, "\u00e8\u2030\u00b2\u00e7\u00b4\u2122" for two kanji. A run of such characters is put
# back only when it really is UTF-8 underneath.
MOJIBAKE_RUN = re.compile(r"[\u0080-\u00ff\u0152-\u2122]{2,}")


class _AsWritten(HTMLFormatter):
    """Attributes in the order the script set them, not sorted."""

    def __init__(self) -> None:
        super().__init__(entity_substitution=EntitySubstitution.substitute_xml)

    def attributes(self, tag: Tag):
        return list(tag.attrs.items())


class UnplacedImage(Exception):
    """A post shows an image that has no chosen name."""

    def __init__(self, slug: str, src: str, why: str = "no chosen name"):
        super().__init__(f"{slug}: cannot place image {src} ({why})")
        self.slug = slug
        self.src = src


class MissingWords(Exception):
    """A word change names text its post does not contain."""


@dataclass(frozen=True)
class Image:
    year: int
    name: str
    ext: str
    width: int
    height: int

    def shown_url(self) -> str:
        return f"{IMAGE_HOST}/{self.year}/{self.name}_1000.{self.ext}"

    def original_url(self) -> str:
        return f"{IMAGE_HOST}/{self.year}/{self.name}.{self.ext}"


class ImageIndex:
    """Finds the b.rn image for an image a WordPress post shows."""

    def __init__(self, media: list[dict], names: list[dict], manifest: list[dict]):
        self._upload_of_attachment = {}
        for item in media:
            path = upload_path(item.get("source_url"))
            if path is not None:
                self._upload_of_attachment[int(item["id"])] = path
        self._row_of_upload = {row["wordpress_files"]: row for row in names}
        self._row_of_name = {
            row["chosen_name"]: row for row in names if row["chosen_name"]
        }
        self._rows_of_number: dict[int, list[dict]] = {}
        for row in names:
            self._rows_of_number.setdefault(int(row["image"]), []).append(row)
        self._size_of_path = {
            row["path"]: (int(row["width"]), int(row["height"])) for row in manifest
        }
        self._ext_of_name = {}
        for row in manifest:
            match = re.fullmatch(r"art/mazes/\d{4}/([^/]+)\.([A-Za-z0-9]+)", row["path"])
            if match and not match.group(1).endswith("_1000"):
                self._ext_of_name[match.group(1)] = match.group(2)

    def find(self, attachment_id: int | None, href: str | None, src: str) -> Image:
        """The image for one <img>. Raises LookupError when there is none."""
        row = None
        if attachment_id is not None:
            row = self._row_of_upload.get(self._upload_of_attachment.get(attachment_id, ""))
        href_path = upload_path(href)
        if row is None and href_path is not None:
            row = self._row_of_upload.get(href_path)
        if row is None and href_path in CONFIRMED_SUBSTITUTIONS:
            rows = self._rows_of_number[CONFIRMED_SUBSTITUTIONS[href_path]]
            if len(rows) == 1:
                row = rows[0]
        if row is None:
            raise LookupError("no chosen name")
        if row["keep"] != "yes":
            raise LookupError("Rob left this image out")
        return self._image(SHOWN_INSTEAD.get(row["chosen_name"], row["chosen_name"]))

    def _image(self, name: str) -> Image:
        if name not in self._row_of_name:
            raise LookupError(f"{name} is not in the names list")
        ext = self._ext_of_name.get(name)
        if ext is None:
            raise LookupError(f"{name} is not in the manifest")
        year = int(name[:4])
        size = self._size_of_path.get(f"art/mazes/{year}/{name}_1000.{ext}")
        if size is None:
            raise LookupError(f"{name}_1000.{ext} is not in the manifest")
        return Image(year, name, ext, size[0], size[1])


def upload_path(url: str | None) -> str | None:
    """The part of a WordPress upload URL after wp-content/uploads/."""
    match = UPLOADS.match(url or "")
    return match.group(1) if match else None


def repair_mojibake(text: str) -> str:
    def put_back(match: re.Match) -> str:
        try:
            return match.group(0).encode("cp1252").decode("utf-8")
        except (UnicodeEncodeError, UnicodeDecodeError):
            return match.group(0)

    text = MOJIBAKE_RUN.sub(put_back, text)
    # One post has the "\u00c2" with an ordinary space after it.
    text = re.sub(r" ?\u00c2 ", " ", text)
    return re.sub(r"[ \u00a0]*\u00a0[ \u00a0]*", " ", text)


def clean_body(
    html_text: str,
    images: ImageIndex,
    changes: list[tuple[str, str]],
    slug: str = "",
    title: str = "",
) -> str:
    """One post's HTML as the site keeps it."""
    cut = html_text.find(SHARE_BUTTONS)
    if cut >= 0:
        html_text = html_text[:cut]
    soup = BeautifulSoup(repair_mojibake(html_text), "html.parser")

    for tag in soup.find_all(DROPPED_WITH_CONTENTS):
        tag.decompose()
    for wrapper in soup.find_all(class_="easySpoilerWrapper"):
        _spoiler_to_details(soup, wrapper, slug)
    for img in soup.find_all("img"):
        _image_to_figure(soup, img, images, slug, title)
    _lift_blocks_out_of_paragraphs(soup)
    _keep_only_allowed(soup)
    for anchor in soup.find_all("a"):
        own = OWN_SITE.match(anchor.get("href", ""))
        if own:
            anchor["href"] = own.group(1) or "/"
    for paragraph in soup.find_all("p"):
        if not paragraph.get_text(strip=True) and not paragraph.find("img"):
            paragraph.decompose()

    blocks = []
    for node in soup.contents:
        text = node.decode(formatter=_AsWritten()) if isinstance(node, Tag) else str(node)
        if text.strip():
            blocks.append(text.strip())
    body = "\n".join(blocks).replace("/>", ">")

    for old, new in changes:
        if old not in body:
            raise MissingWords(f"{slug}: the words to change are not there: {old}")
        body = body.replace(old, new)
    return body + "\n"


def _spoiler_to_details(soup: BeautifulSoup, wrapper: Tag, slug: str) -> None:
    details = soup.new_tag("details")
    summary = soup.new_tag("summary")
    summary.string = SPOILER_SUMMARY_BY_SLUG.get(slug, SPOILER_SUMMARY)
    details.append(summary)
    hidden = wrapper.find(class_="easySpoilerSpoils")
    if hidden is not None:
        for child in list(hidden.contents):
            details.append(child.extract())
    # html.parser nests the wrapper inside an open <p> in some posts.
    wrapper.replace_with(details)


def _image_to_figure(
    soup: BeautifulSoup, img: Tag, images: ImageIndex, slug: str, title: str
) -> None:
    src = img.get("src", "")
    link = img.parent if isinstance(img.parent, Tag) and img.parent.name == "a" else None
    attachment = re.search(r"wp-image-(\d+)", " ".join(img.get("class", [])))
    try:
        image = images.find(
            int(attachment.group(1)) if attachment else None,
            link.get("href") if link else None,
            src,
        )
    except LookupError as error:
        raise UnplacedImage(slug, src, str(error)) from error

    figure = soup.new_tag("figure")
    figure["class"] = "maze"
    anchor = soup.new_tag("a", href=image.original_url())
    new_img = soup.new_tag("img")
    new_img["src"] = image.shown_url()
    new_img["width"] = str(image.width)
    new_img["height"] = str(image.height)
    new_img["alt"] = img.get("alt", "").strip() or title
    anchor.append(new_img)
    figure.append(anchor)

    outer = link or img
    box = outer.parent
    if isinstance(box, Tag) and "wp-caption" in box.get("class", []):
        caption = box.find(class_="wp-caption-text")
        if caption is not None and caption.get_text(strip=True):
            figcaption = soup.new_tag("figcaption")
            for child in list(caption.contents):
                figcaption.append(child.extract())
            figure.append(figcaption)
        box.replace_with(figure)
    else:
        outer.replace_with(figure)


def _lift_blocks_out_of_paragraphs(soup: BeautifulSoup) -> None:
    """A figure or details cannot sit inside a <p>, nor loose in a <details>."""
    for paragraph in soup.find_all("p"):
        if not any(isinstance(c, Tag) and c.name in BLOCK_TAGS for c in paragraph.contents):
            continue
        pieces = _as_blocks(soup, list(paragraph.contents))
        for piece in pieces:
            paragraph.insert_before(piece)
        paragraph.decompose()
    for details in soup.find_all("details"):
        summary = details.find("summary")
        rest = [c for c in list(details.contents) if c is not summary]
        for piece in _as_blocks(soup, rest):
            details.append(piece)


def _as_blocks(soup: BeautifulSoup, nodes: list) -> list[Tag]:
    """Block tags as they are; each run of anything else in a <p> of its own."""
    blocks: list[Tag] = []
    run: list = []

    def close_run() -> None:
        while run and _is_break_or_space(run[0]):
            run.pop(0)
        while run and _is_break_or_space(run[-1]):
            run.pop()
        if run:
            paragraph = soup.new_tag("p")
            for item in run:
                paragraph.append(item)
            blocks.append(paragraph)
        run.clear()

    for node in nodes:
        node.extract()
        if isinstance(node, Tag) and node.name in BLOCK_TAGS:
            close_run()
            blocks.append(node)
        else:
            run.append(node)
    close_run()
    return blocks


def _is_break_or_space(node) -> bool:
    if isinstance(node, Tag):
        return node.name == "br"
    return isinstance(node, NavigableString) and not str(node).strip()


def _keep_only_allowed(soup: BeautifulSoup) -> None:
    for tag in soup.find_all(True):
        if tag.name not in ALLOWED_TAGS:
            tag.unwrap()
            continue
        keep = ALLOWED_ATTRIBUTES.get(tag.name, ())
        is_maze_figure = tag.name == "figure" and tag.get("class") in ("maze", ["maze"])
        for attribute in list(tag.attrs):
            if attribute in keep or (attribute == "class" and is_maze_figure):
                continue
            del tag[attribute]
    for anchor in soup.find_all("a"):
        if not anchor.get("href"):
            anchor.unwrap()


def clean_posts(
    posts: list[dict], images: ImageIndex, changes: dict[str, list[tuple[str, str]]]
) -> list[dict]:
    """Every kept post as one record, oldest first."""
    mazes = []
    unused = set(changes)
    for post in sorted(posts, key=lambda p: (p["date"], p["id"])):
        slug = urllib.parse.unquote(post["slug"])
        if slug in DROPPED_SLUGS:
            continue
        title = repair_mojibake(html.unescape(post["title"]["rendered"]))
        created = post["date"].replace("T", " ")
        unused.discard(slug)
        mazes.append({
            "year": int(created[:4]),
            "slug": slug,
            "title": title,
            "created": created,
            "last_featured": created,
            "body_html": clean_body(
                post["content"]["rendered"], images, changes.get(slug, []), slug, title
            ),
        })
    if unused:
        raise MissingWords("word changes for posts that are not kept: " + ", ".join(sorted(unused)))
    return mazes


def read_tsv(path: str) -> list[dict]:
    with open(path, encoding="utf-8", newline="") as handle:
        return list(csv.DictReader(handle, delimiter="\t", quoting=csv.QUOTE_NONE))


def read_changes(path: str) -> dict[str, list[tuple[str, str]]]:
    changes: dict[str, list[tuple[str, str]]] = {}
    for row in read_tsv(path):
        changes.setdefault(row["slug"], []).append((row["old"], row["new"]))
    return changes


def main(argv: list[str]) -> int:
    parser = argparse.ArgumentParser(description=__doc__.split("\n")[0])
    for name in ("posts", "media", "names", "manifest", "changes", "out"):
        parser.add_argument("--" + name, required=True)
    args = parser.parse_args(argv)

    with open(args.posts, encoding="utf-8") as handle:
        posts = json.load(handle)
    with open(args.media, encoding="utf-8") as handle:
        media = json.load(handle)
    images = ImageIndex(media, read_tsv(args.names), read_tsv(args.manifest))
    try:
        mazes = clean_posts(posts, images, read_changes(args.changes))
    except (UnplacedImage, MissingWords) as error:
        print(error, file=sys.stderr)
        return 1
    with open(args.out, "w", encoding="utf-8") as handle:
        json.dump(mazes, handle, indent=2, ensure_ascii=False)
        handle.write("\n")
    print(f"{len(mazes)} mazes")
    return 0


if __name__ == "__main__":
    sys.exit(main(sys.argv[1:]))
