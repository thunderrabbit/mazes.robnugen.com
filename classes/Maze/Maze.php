<?php

declare(strict_types=1);

namespace Maze;

/**
 * One maze as the `mazes` table holds it.
 */
final readonly class Maze
{
    /**
     * A year and a slug each become a folder name under wwwroot/, so these
     * two patterns are what keeps a maze file from naming any other place.
     * Neither lets through a dot, a slash or an empty string.
     */
    public const string YEAR_PATTERN = '/\A(19|20)[0-9]{2}\z/';

    /**
     * Lower-case letters and digits of any script, and hyphens after the
     * first character: one maze's WordPress address is in Japanese.
     */
    public const string SLUG_PATTERN = '/\A[\p{Ll}\p{Lo}\p{N}][\p{Ll}\p{Lo}\p{N}-]{0,189}\z/u';

    public function __construct(
        public int $maze_id,
        public int $year,
        public string $slug,
        public string $title,
        public string $body_html,
        public string $created_at,
        public ?string $last_featured_at,
    ) {
    }

    /**
     * The maze's address on the site, ready for an href: "/2012/trianglish/".
     */
    public function path(): string
    {
        return '/' . $this->year . '/' . rawurlencode($this->slug) . '/';
    }

    /**
     * @param array<string, mixed> $row a row of `mazes`
     */
    public static function fromRow(array $row): self
    {
        $last_featured_at = $row['last_featured_at'] ?? null;

        return new self(
            maze_id: self::int($row, 'maze_id'),
            year: self::int($row, 'maze_year'),
            slug: self::string($row, 'slug'),
            title: self::string($row, 'title'),
            body_html: self::string($row, 'body_html'),
            created_at: self::string($row, 'created_at'),
            last_featured_at: $last_featured_at === null ? null : self::string($row, 'last_featured_at'),
        );
    }

    /**
     * @param array<string, mixed> $row
     */
    private static function int(array $row, string $column): int
    {
        $value = $row[$column] ?? null;
        if (is_int($value)) {
            return $value;
        }
        // MySQL hands numbers back as strings unless the driver is told not to.
        if (is_string($value) && ctype_digit($value)) {
            return (int) $value;
        }
        throw new \UnexpectedValueException("mazes.$column is not a whole number.");
    }

    /**
     * @param array<string, mixed> $row
     */
    private static function string(array $row, string $column): string
    {
        $value = $row[$column] ?? null;
        if (!is_string($value)) {
            throw new \UnexpectedValueException("mazes.$column is not text.");
        }
        return $value;
    }
}
