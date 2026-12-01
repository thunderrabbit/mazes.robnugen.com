<?php

declare(strict_types=1);

namespace Maze;

/**
 * Turns what was typed into the new-maze form into a maze's body_html:
 * the description as paragraphs, then each image as a figure in the shape
 * the mazes from WordPress have.
 *
 * Everything typed is escaped here. The page prints body_html as it is.
 */
final class BodyHtml
{
    /**
     * @param string $title the maze's title, an image's alt text when it has no caption
     * @param string $description plain text. A blank line starts a new paragraph
     * @param list<MazeImage> $images
     */
    public static function build(string $title, string $description, array $images): string
    {
        $pieces = [];

        // A browser posts a textarea's line ends as \r\n.
        $text = str_replace(["\r\n", "\r"], "\n", $description);
        foreach (preg_split('/\n[ \t]*(?:\n[ \t]*)+/', $text) ?: [] as $paragraph) {
            $paragraph = trim($paragraph);
            if ($paragraph !== '') {
                $pieces[] = '<p>' . self::escape($paragraph) . '</p>';
            }
        }

        foreach ($images as $image) {
            $caption = trim($image->caption);
            $pieces[] = '<figure class="maze"><a href="' . self::escape($image->full) . '">'
                . '<img src="' . self::escape($image->w1000) . '"'
                . ' width="' . $image->width . '" height="' . $image->height . '"'
                . ' alt="' . self::escape($caption === '' ? $title : $caption) . '"></a>'
                . ($caption === '' ? '' : '<figcaption>' . self::escape($caption) . '</figcaption>')
                . '</figure>';
        }

        return $pieces === [] ? '' : implode("\n", $pieces) . "\n";
    }

    private static function escape(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
    }
}
