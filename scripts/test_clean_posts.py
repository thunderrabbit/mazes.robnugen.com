"""Tests for clean_posts.py.

    python3 -I scripts/test_clean_posts.py

The HTML here is cut from the real posts, because the files WordPress gave
leave git once they are parsed down. Names and sizes are the real ones from
images/chosen_names.tsv and the image manifest.
"""

import os
import re
import sys
import unittest

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))

import clean_posts  # noqa: E402
from clean_posts import (  # noqa: E402
    ImageIndex, MissingWords, UnplacedImage, clean_body, clean_posts as clean_all,
)

UP = "http://www.mazes.robnugen.com/wp-content/uploads/"
B = "https://b.robnugen.com/art/mazes/"
SHARE = (
    '<div class="addtoany_share_save_container addtoany_content_bottom">'
    '<div class="a2a_kit"><a class="a2a_dd" href="https://www.addtoany.com/share">'
    '<img src="https://www.mazes.robnugen.com/wp-content/plugins/add-to-any/share.png"'
    ' alt="Share"/></a></div></div>'
)

# image, chosen_name, keep, wordpress_files, ext, width and height of _1000
IMAGES = [
    (1, "2010_feb_7_simple_labyrinth", "yes",
     "2011/03/Simple_Labyrinth_7_Feb_2010.jpg", "jpg", 677, 800),
    (11, "2011_may_3_duplic8_spirals", "yes", "2011/04/8-spirals.jpeg", "jpeg", 940, 998),
    (37, "2011_aug_16_arrowed_triangles", "yes",
     "2011/08/arrowed_triangles1.png", "png", 720, 998),
    (62, "2012_jul_17_trianglish", "yes", "2012/07/trianglish.jpg", "jpg", 853, 998),
    (101, "2014_aug_5_square_business_card_1", "yes",
     "2014/06/www.amazeaweek.net-tighter-curves.png", "png", 618, 441),
    (136, "2014_oct_14_ellipses_with_ribbons_white", "yes",
     "2014/08/ellipses-with-ribbons-original.png", "png", 1000, 706),
    (136, "2014_oct_14_ellipses_with_ribbons_transparent", "yes",
     "2014/08/ellipses-with-ribbons.png", "png", 1000, 706),
    (140, "2014_sep_23_how_i_make_tiled_mazes_021_final", "yes",
     "2014/09/how_i_make_tiled_mazes_021_final.png", "png", 1000, 706),
    (141, "2014_sep_23_how_i_make_tiled_mazes_001_base", "yes",
     "2014/09/how_i_make_tiled_mazes_001_base.png", "png", 1000, 706),
    (142, "2014_sep_23_how_i_make_tiled_mazes_020_proof", "yes",
     "2014/09/how_i_make_tiled_mazes_020_proof.png", "png", 1000, 706),
    (153, "", "no", "2015/01/04-turn-off-solution-lines.png", "png", 0, 0),
    (154, "2015_jan_27_four_exits_for_skankingrove", "yes",
     "2015/01/06-colorized.png", "png", 1000, 706),
]
# attachment id -> upload path, as media.json has them
MEDIA = {
    6: "2011/03/Simple_Labyrinth_7_Feb_2010.jpg",
    29: "2011/04/8-spirals.jpeg",
    112: "2011/08/arrowed_triangles1.png",
    241: "2012/07/trianglish.jpg",
    287: "2014/06/www.mazes.robnugen.com-tighter-curves.png",
    299: "2014/08/ellipses-with-ribbons.png",
    321: "2014/09/how_i_make_tiled_mazes_021_final.png",
    322: "2014/09/how_i_make_tiled_mazes_001_base.png",
    340: "2014/09/how_i_make_tiled_mazes_020_proof.png",
    401: "2015/01/04-turn-off-solution-lines.png",
    402: "2015/01/06-colorized.png",
}


def index() -> ImageIndex:
    names = [
        {"image": str(number), "chosen_name": name, "keep": keep, "wordpress_files": path}
        for number, name, keep, path, _ext, _w, _h in IMAGES
    ]
    manifest = []
    for _number, name, keep, _path, ext, width, height in IMAGES:
        if keep != "yes":
            continue
        folder = f"art/mazes/{name[:4]}"
        manifest.append({"path": f"{folder}/{name}.{ext}", "width": "1200", "height": "1300"})
        manifest.append(
            {"path": f"{folder}/{name}_1000.{ext}", "width": str(width), "height": str(height)}
        )
        manifest.append({"path": f"{folder}/thumbs/{name}.{ext}", "width": "169", "height": "199"})
    media = [{"id": number, "source_url": UP.replace("http:", "https:") + path}
             for number, path in MEDIA.items()]
    return ImageIndex(media, names, manifest)


def captioned(attachment: int, href: str, src: str, caption: str, alt: str = "") -> str:
    return (
        f'<div id="attachment_{attachment}" style="width: 750px" class="wp-caption aligncenter">'
        f'<a href="{UP}{href}"><img loading="lazy" decoding="async"'
        f' aria-describedby="caption-attachment-{attachment}"'
        f' class="size-large wp-image-{attachment}" title="t" src="{UP}{src}" alt="{alt}"'
        f' width="740" height="867" srcset="{UP}{src} 874w" sizes="auto" /></a>'
        f'<p id="caption-attachment-{attachment}" class="wp-caption-text">{caption}</p></div>'
    )


def bare(attachment: int, href: str, src: str) -> str:
    return (
        f'<p><a href="{UP}{href}"><img loading="lazy" class="alignnone size-large'
        f' wp-image-{attachment}" title="t" src="{UP}{src}" alt="" width="738"'
        f' height="1024" /></a></p>'
    )


TRIANGLISH = (
    "<p>Travel from dot to dot between black lines.</p>\n"
    + captioned(241, "2012/07/trianglish.jpg", "2012/07/trianglish-874x1024.jpg", "from dot to dot")
    + "\n" + SHARE
)

SPOILER_OPEN = (
    "<div class='easySpoilerWrapper' style=''>\n"
    "<table class='easySpoilerTable' border='0' style='text-align:center;'>\n"
    "<tr style='white-space:normal;'>\n"
    "<th class='easySpoilerTitleA' style='font-size:120%;'>Spoiler Inside</th>\n"
    "<th class='easySpoilerTitleB'><a href='' onclick='wpSpoilerSelect(\"x\"); return false;'"
    " class='easySpoilerButtonOther'>Select</a><a href='' onclick='wpSpoilerToggle(\"x\");'"
    " id='x_action' class='easySpoilerButton' value=\"Show\">Show</></th>\n"
    "</tr>\n"
    "<tr><td class='easySpoilerRow' colspan='2'><div id='x' class='easySpoilerSpoils'"
    "  style='display:none;'>\n"
)
SPOILER_CLOSE = (
    "\n</div></td></tr>\n</table>\n"
    "<div class='easySpoilerConclude' style=''><table class='easySpoilerTable'><tr>"
    "<th class='easySpoilerEnd'></th><td class='easySpoilerEnd' colspan='2'></td></tr>"
    "</table></div>\n</div>\n"
)


def swirly() -> str:
    def step(attachment: int, name: str, wrap: str) -> str:
        link = (
            f'<a href="{UP}2014/09/{name}.png"><img loading="lazy" src="{UP}2014/09/'
            f'{name}-1024x723.png" alt="{name}" width="740" height="522"'
            f' class="aligncenter size-large wp-image-{attachment}" /></a>'
        )
        return wrap.replace("LINK", link)

    return (
        "<p>Start from one dot and go to the other dot.</p>\n"
        + captioned(321, "2014/09/how_i_make_tiled_mazes_021_final.png",
                    "2014/09/how_i_make_tiled_mazes_021_final-1024x723.png",
                    "from dot to dot", "from dot to dot")
        + "\n<p>Click the spoiler to see 20 steps how this was made, including the solution!</p>\n\n"
        + SPOILER_OPEN
        + "<br />\n" + step(322, "how_i_make_tiled_mazes_001_base", "LINK<br />")
        + "\n" + step(340, "how_i_make_tiled_mazes_020_proof", "<p>LINK<br />")
        + SPOILER_CLOSE + "\n" + SHARE
    )


class CleanBodyTest(unittest.TestCase):
    def test_drops_share_buttons(self):
        body = clean_body(TRIANGLISH, index(), [])
        self.assertNotIn("addtoany", body)
        self.assertNotIn("Share", body)
        self.assertTrue(body.endswith("</figure>\n"))

    def test_caption_becomes_figure(self):
        body = clean_body(TRIANGLISH, index(), [], "trianglish", "trianglish")
        self.assertEqual(
            "<p>Travel from dot to dot between black lines.</p>\n"
            '<figure class="maze">'
            f'<a href="{B}2012/2012_jul_17_trianglish.jpg">'
            f'<img src="{B}2012/2012_jul_17_trianglish_1000.jpg"'
            ' width="853" height="998" alt="trianglish"></a>'
            "<figcaption>from dot to dot</figcaption></figure>\n",
            body,
        )

    def test_bare_image_becomes_figure_without_caption(self):
        html = "<p>From arrow to arrow</p>\n" + bare(
            112, "2011/08/arrowed_triangles.png", "2011/08/arrowed_triangles1-738x1024.png"
        )
        body = clean_body(html, index(), [], "arrowed-triangles", "arrowed triangles")
        self.assertEqual(
            "<p>From arrow to arrow</p>\n"
            '<figure class="maze">'
            f'<a href="{B}2011/2011_aug_16_arrowed_triangles.png">'
            f'<img src="{B}2011/2011_aug_16_arrowed_triangles_1000.png"'
            ' width="720" height="998" alt="arrowed triangles"></a></figure>\n',
            body,
        )

    def test_alt_is_the_posts_own_when_it_has_one(self):
        html = captioned(241, "2012/07/trianglish.jpg", "2012/07/trianglish.jpg", "c", "dots")
        self.assertIn('alt="dots"', clean_body(html, index(), [], "trianglish", "trianglish"))

    def test_finds_image_by_attachment(self):
        image = index().find(
            29, UP + "2011/04/duplic8-spirals.jpeg", UP + "2011/04/8-spirals-964x1024.jpg"
        )
        self.assertEqual("2011_may_3_duplic8_spirals", image.name)
        self.assertEqual((2011, "jpeg", 940, 998),
                         (image.year, image.ext, image.width, image.height))

    def test_three_confirmed_substitutions(self):
        images = index()
        # No attachment to go by: the address the post links is all there is.
        cases = {
            "2014/06/www.mazes.robnugen.com-tighter-curves.png":
                "2014_aug_5_square_business_card_1",
            "2011/08/arrowed_triangles.png": "2011_aug_16_arrowed_triangles",
            "2011/04/duplic8-spirals.jpeg": "2011_may_3_duplic8_spirals",
        }
        for path, name in cases.items():
            self.assertEqual(name, images.find(None, UP + path, UP + path).name)
        # The business card's attachment names the file that is gone.
        gone = "2014/06/www.mazes.robnugen.com-tighter-curves.png"
        self.assertEqual(
            "2014_aug_5_square_business_card_1", images.find(287, UP + gone, UP + gone).name
        )

    def test_ellipses_uses_white(self):
        path = "2014/08/ellipses-with-ribbons.png"
        image = index().find(299, UP + path, UP + path)
        self.assertEqual("2014_oct_14_ellipses_with_ribbons_white", image.name)

    def test_image_year_folder_is_the_year_in_its_name(self):
        html = captioned(6, "2011/03/Simple_Labyrinth_7_Feb_2010.jpg",
                         "2011/03/Simple_Labyrinth_7_Feb_2010.jpg", "c")
        self.assertIn(f"{B}2010/2010_feb_7_simple_labyrinth_1000.jpg",
                      clean_body(html, index(), [], "hello-world", "Hello world!"))

    def test_unplaced_image_stops(self):
        html = bare(999, "2013/01/nobody-named-this.png", "2013/01/nobody-named-this.png")
        with self.assertRaises(UnplacedImage) as raised:
            clean_body(html, index(), [], "some-post", "Some post")
        self.assertEqual("some-post", raised.exception.slug)
        self.assertEqual(UP + "2013/01/nobody-named-this.png", raised.exception.src)

    def test_left_out_image(self):
        shows_it = bare(401, "2015/01/04-turn-off-solution-lines.png",
                        "2015/01/04-turn-off-solution-lines.png")
        with self.assertRaises(UnplacedImage):
            clean_body(shows_it, index(), [], "four-exits", "four exits")
        # The real post shows only the coloured one.
        real = captioned(402, "2015/01/06-colorized.png", "2015/01/06-colorized.png", "c")
        self.assertIn("2015_jan_27_four_exits_for_skankingrove",
                      clean_body(real, index(), [], "four-exits", "four exits"))

    def test_only_allowed_tags(self):
        html = (
            '<p>one <span style="color:red">two</span> <em class="x">three</em></p>'
            "<blockquote class=\"twitter-tweet\"><div><strong>four<br/>five</strong></div>"
            "</blockquote><p><script async src=\"//example.test/w.js\"></script></p>"
            "<style>p{color:red}</style>"
            '<p><a href="http://www.gimp.org/" onclick="x()" target="_blank">gimp</a></p>'
            + swirly()
        )
        body = clean_body(html, index(), [], "swirly-waves-the-making-of", "t")
        allowed = set("p a br blockquote em strong table tr th td figure figcaption img"
                      " details summary".split())
        self.assertLessEqual(set(re.findall(r"<([a-z0-9]+)", body)), allowed)
        for tag, attributes in re.findall(r"<([a-z0-9]+)((?: [^>]*)?)>", body):
            names = set(re.findall(r' ([a-z-]+)="', attributes))
            if tag == "a":
                self.assertEqual({"href"}, names)
            elif tag == "img":
                self.assertEqual({"src", "width", "height", "alt"}, names)
            elif tag == "figure":
                self.assertEqual(' class="maze"', attributes)
            else:
                self.assertEqual("", attributes, tag)
        self.assertNotIn("example.test", body)
        self.assertNotIn("color:red", body)
        self.assertIn("one two <em>three</em>", body)
        self.assertIn("<strong>four<br>five</strong>", body)

    def test_mojibake(self):
        html = "<p>email he had sent. \u00c2\u00a0I asked \u00c2 twice. \u00a0 \u00a0Done</p>"
        body = clean_body(html, index(), [])
        self.assertEqual("<p>email he had sent. I asked twice. Done</p>\n", body)

    def test_mojibake_of_other_characters(self):
        html = "<p>drawn on \u00e8\u2030\u00b2\u00e7\u00b4\u2122, white paperboard; caf\u00e9</p>"
        self.assertEqual("<p>drawn on \u8272\u7d19, white paperboard; caf\u00e9</p>\n",
                         clean_body(html, index(), []))

    def test_spoiler_becomes_details(self):
        body = clean_body(swirly(), index(), [], "swirly-waves-the-making-of", "swirly")
        self.assertEqual(1, body.count("<details>"))
        self.assertIn("<details><summary>20 steps how this was made</summary><figure", body)
        inside = body[body.index("<details>"):body.index("</details>")]
        self.assertEqual(2, inside.count('<figure class="maze">'))
        self.assertEqual(3, body.count('<figure class="maze">'))
        for word in ("Select", "Show", "Spoiler Inside", "easySpoiler", "<table", "<br"):
            self.assertNotIn(word, body)
        self.assertTrue(body.endswith("</figure></details>\n"))

    def test_other_spoilers_say_spoiler(self):
        html = SPOILER_OPEN + "<p>" + captioned(
            402, "2015/01/06-colorized.png", "2015/01/06-colorized.png", "solved", "solved"
        ) + SPOILER_CLOSE
        body = clean_body(html, index(), [], "burger", "burger")
        self.assertTrue(body.startswith('<details><summary>Spoiler</summary><figure class="maze">'))
        self.assertIn("<figcaption>solved</figcaption></figure></details>", body)

    def test_own_links_made_relative(self):
        html = (
            '<p><a href="http://www.mazes.robnugen.com/2012/trianglish/">a</a>'
            ' <a href="https://mazes.robnugen.com/2012/enlined-shapes/">b</a>'
            ' <a href="http://www.gimp.org/">c</a></p>'
        )
        body = clean_body(html, index(), [])
        self.assertIn('<a href="/2012/trianglish/">a</a>', body)
        self.assertIn('<a href="/2012/enlined-shapes/">b</a>', body)
        self.assertIn('<a href="http://www.gimp.org/">c</a>', body)

    def test_word_changes(self):
        html = "<p>Watch this space for a maze each week!</p>"
        change = ("Watch this space for a maze each week!", "Come back for new mazes regularly!")
        self.assertEqual("<p>Come back for new mazes regularly!</p>\n",
                         clean_body(html, index(), [change], "hello-world"))
        with self.assertRaises(MissingWords):
            clean_body("<p>Other words.</p>", index(), [change], "hello-world")

    def test_text_is_escaped_once(self):
        body = clean_body("<p>Cats &amp; dogs &lt;3 &#8217;</p>", index(), [])
        self.assertEqual("<p>Cats &amp; dogs &lt;3 \u2019</p>\n", body)


class CleanPostsTest(unittest.TestCase):
    def posts(self) -> list:
        def post(number, date, slug, title, content):
            return {"id": number, "date": date, "slug": slug, "status": "publish",
                    "title": {"rendered": title}, "content": {"rendered": content}}

        return [
            post(300, "2014-08-06T08:32:38", "mazes-for-stellar", "Mazes for stellar!",
                 '<blockquote class="twitter-tweet"><p>tweet</p></blockquote>'),
            post(200, "2012-07-17T00:10:58", "trianglish", "trianglish", TRIANGLISH),
            post(20, "2011-04-16T01:02:26", "4x4-mullinax", "4&#215;4 Mullinax", "<p>x</p>"),
            post(21, "2011-04-16T01:02:26", "same-second", "Same second", "<p>y</p>"),
            post(400, "2015-07-07T23:40:50", "%e4%b8%83%e5%a4%95-2015",
                 "\u00e4\u00b8\u0192\u00e5\u00a4\u2022 2015", "<p>z</p>"),
        ]

    def test_stellar_dropped(self):
        mazes = clean_all(self.posts(), index(), {})
        self.assertEqual(4, len(mazes))
        self.assertNotIn("mazes-for-stellar", [maze["slug"] for maze in mazes])

    def test_title_unescaped(self):
        mazes = {maze["slug"]: maze for maze in clean_all(self.posts(), index(), {})}
        self.assertEqual("4\u00d74 Mullinax", mazes["4x4-mullinax"]["title"])

    def test_sorted_by_created_then_wordpress_id(self):
        slugs = [maze["slug"] for maze in clean_all(self.posts(), index(), {})]
        self.assertEqual(["4x4-mullinax", "same-second", "trianglish", "\u4e03\u5915-2015"], slugs)

    def test_record_shape(self):
        maze = clean_all(self.posts(), index(), {})[2]
        self.assertEqual(
            ["year", "slug", "title", "created", "last_featured", "body_html"], list(maze)
        )
        self.assertEqual(2012, maze["year"])
        self.assertEqual("2012-07-17 00:10:58", maze["created"])
        self.assertEqual(maze["created"], maze["last_featured"])

    def test_encoded_slug_and_title_are_read_as_text(self):
        maze = clean_all(self.posts(), index(), {})[3]
        self.assertEqual("\u4e03\u5915-2015", maze["slug"])
        self.assertEqual("\u4e03\u5915 2015", maze["title"])

    def test_word_change_for_a_post_not_kept_is_an_error(self):
        with self.assertRaises(MissingWords):
            clean_all(self.posts(), index(), {"no-such-post": [("a", "b")]})


class SettingsTest(unittest.TestCase):
    def test_substitutions_are_the_three_rob_confirmed(self):
        self.assertEqual([11, 37, 101], sorted(clean_posts.CONFIRMED_SUBSTITUTIONS.values()))


if __name__ == "__main__":
    unittest.main()
