<?php

declare(strict_types=1);

namespace Maze;

/**
 * One image on a maze being made in the admin's form: the two addresses
 * badmin filed it at on b.robnugen.com, the size of the smaller copy, and
 * the caption typed for it.
 */
final readonly class MazeImage
{
    /**
     * The only addresses an image may have. They are printed into public
     * HTML, so this lets through nothing but a year folder and a file name
     * of letters, digits, _ and -, which is what badmin files.
     */
    public const string URL_PATTERN = '#\Ahttps://b\.robnugen\.com/art/mazes/[0-9]{4}/[A-Za-z0-9_-]+\.[A-Za-z0-9]+\z#';

    /**
     * @param string $full the image as uploaded
     * @param string $w1000 the copy at most 1000 pixels wide, which the page shows
     * @param int $width of the $w1000 copy
     * @param int $height of the $w1000 copy
     */
    public function __construct(
        public string $full,
        public string $w1000,
        public int $width,
        public int $height,
        public string $caption,
    ) {
    }
}
