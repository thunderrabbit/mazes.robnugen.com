<?php

declare(strict_types=1);

namespace Maze;

/**
 * The admin's new-maze form as it was posted: what was typed, kept so the
 * form can show it again, and every problem with it.
 *
 * Nothing here trusts the page's script. The hidden image fields are what
 * the script copied from badmin's message, and they are checked again
 * because they end up in public HTML.
 */
final readonly class NewMazeForm
{
    private const int TITLE_MAX = 255;

    /** A slug becomes a folder name, and a file system holds 255 bytes in one. */
    private const int SLUG_MAX_BYTES = 255;
    private const int SIDE_MAX = 20000;
    private const string IMAGE_NAME_PATTERN = '/\A[a-z0-9_-]*\z/';
    private const array IMAGE_FIELDS = ['image_full', 'image_w1000', 'image_width', 'image_height', 'image_caption'];

    /**
     * @param string $date as typed, YYYY-MM-DD when it has no problem
     * @param string $image_name only what the upload popup is given. Never stored
     * @param list<MazeImage> $images the images that passed
     * @param list<string> $problems empty when the maze can be saved
     */
    private function __construct(
        public string $title,
        public string $slug,
        public string $date,
        public string $image_name,
        public string $description,
        public array $images,
        public array $problems,
    ) {
    }

    /**
     * The form before anything is typed.
     *
     * @param string $today as YYYY-MM-DD
     */
    public static function blank(string $today): self
    {
        return new self('', '', $today, '', '', [], []);
    }

    /**
     * @param mixed $post the posted fields ($_POST)
     */
    public static function fromPost(mixed $post): self
    {
        $title = trim(self::text($post, 'title'));
        $slug = trim(self::text($post, 'slug'));
        $date = trim(self::text($post, 'date'));
        $image_name = trim(self::text($post, 'image_name'));
        $description = self::text($post, 'description');

        $problems = [];
        if ($title === '') {
            $problems[] = 'Give the maze a title.';
        } elseif (mb_strlen($title, 'UTF-8') > self::TITLE_MAX) {
            $problems[] = 'The title can be at most ' . self::TITLE_MAX . ' characters.';
        }
        if (preg_match(Maze::SLUG_PATTERN, $slug) !== 1) {
            $problems[] = 'The slug must be lower-case letters, digits and hyphens.';
        } elseif (strlen($slug) > self::SLUG_MAX_BYTES) {
            // The pattern counts characters, and one in Japanese is three bytes.
            $problems[] = 'The slug is too long to be a folder name. Shorten it.';
        }
        $day = \DateTimeImmutable::createFromFormat('!Y-m-d', $date, new \DateTimeZone('UTC'));
        if ($day === false || $day->format('Y-m-d') !== $date) {
            $problems[] = 'The date must be a real date, as YYYY-MM-DD.';
        } elseif (preg_match(Maze::YEAR_PATTERN, substr($date, 0, 4)) !== 1) {
            $problems[] = 'The year must be from 1900 to 2099.';
        }
        if (preg_match(self::IMAGE_NAME_PATTERN, $image_name) !== 1) {
            $problems[] = 'The image name can hold only a-z, 0-9, _ and -.';
        }

        $rows = self::imageRows($post);
        $images = [];
        if ($rows === null) {
            $problems[] = 'The images did not arrive whole. Remove them and upload again.';
            $rows = [];
        }
        foreach ($rows as $index => $row) {
            $image = self::image($row);
            if ($image === null) {
                $problems[] = 'Image ' . ($index + 1) . ' is not one badmin filed. Remove it and upload again.';
                continue;
            }
            $images[] = $image;
        }
        if ($rows === [] && trim($description) === '') {
            $problems[] = 'Give the maze a description or an image.';
        }

        return new self($title, $slug, $date, $image_name, $description, $images, $problems);
    }

    /**
     * The same form with one more problem: what the table said on Save.
     */
    public function withProblem(string $problem): self
    {
        return new self(
            $this->title,
            $this->slug,
            $this->date,
            $this->image_name,
            $this->description,
            $this->images,
            [...$this->problems, $problem],
        );
    }

    /**
     * The year of the maze's address.
     */
    public function year(): int
    {
        $this->mustBeGood();
        // @infection-ignore-all PHP reads "2026-11-30" as 2026 with or without
        // the substr, so no test can tell. It stays to say which part is meant.
        return (int) substr($this->date, 0, 4);
    }

    /**
     * Midnight of the day typed. The site shows only the day.
     */
    public function createdAt(): string
    {
        $this->mustBeGood();
        return $this->date . ' 00:00:00';
    }

    public function bodyHtml(): string
    {
        $this->mustBeGood();
        return BodyHtml::build($this->title, $this->description, $this->images);
    }

    private function mustBeGood(): void
    {
        if ($this->problems !== []) {
            throw new \LogicException('This form has problems, so it has nothing to save.');
        }
    }

    /**
     * One posted field as text. Anything that is not a string of valid
     * UTF-8 (a list from name[]=x, a missing field) reads as empty.
     */
    private static function text(mixed $from, string $name): string
    {
        $value = is_array($from) ? ($from[$name] ?? null) : null;
        return is_string($value) && mb_check_encoding($value, 'UTF-8') ? $value : '';
    }

    /**
     * The five image lists turned into one row per image, or null if they
     * are not five lists of text, all the same length.
     *
     * @return ?list<array<string, string>>
     */
    private static function imageRows(mixed $post): ?array
    {
        $lists = [];
        foreach (self::IMAGE_FIELDS as $field) {
            $list = is_array($post) ? ($post[$field] ?? null) : null;
            if ($list !== null) {
                $lists[$field] = $list;
            }
        }
        if ($lists === []) {
            return [];
        }

        $rows = [];
        $count = null;
        foreach (self::IMAGE_FIELDS as $field) {
            $list = $lists[$field] ?? null;
            if (!is_array($list) || !array_is_list($list) || ($count ??= count($list)) !== count($list)) {
                return null;
            }
            foreach ($list as $index => $value) {
                if (!is_string($value) || !mb_check_encoding($value, 'UTF-8')) {
                    return null;
                }
                $rows[$index][$field] = $value;
            }
        }
        // @infection-ignore-all The rows are filled in order from lists, so this
        // changes nothing. It is how PHPStan knows the result is a list.
        return array_values($rows);
    }

    /**
     * @param array<string, string> $row one image's five posted fields
     */
    private static function image(array $row): ?MazeImage
    {
        $full = $row['image_full'] ?? '';
        $w1000 = $row['image_w1000'] ?? '';
        $width = self::side($row['image_width'] ?? '');
        $height = self::side($row['image_height'] ?? '');
        if (
            preg_match(MazeImage::URL_PATTERN, $full) !== 1
            || preg_match(MazeImage::URL_PATTERN, $w1000) !== 1
            || $width === null
            || $height === null
        ) {
            return null;
        }
        return new MazeImage($full, $w1000, $width, $height, $row['image_caption'] ?? '');
    }

    /**
     * A width or height: digits only, from 1 to SIDE_MAX.
     */
    private static function side(string $digits): ?int
    {
        if (!ctype_digit($digits) || strlen($digits) > 5) {
            return null;
        }
        $side = (int) $digits;
        return $side >= 1 && $side <= self::SIDE_MAX ? $side : null;
    }
}
