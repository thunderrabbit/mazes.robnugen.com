<?php

declare(strict_types=1);

namespace Tests\Unit;

/**
 * Reads db_schemas/01_mazes/ the way the site does: split on every
 * semicolon, as Database\Base::executeMultipleSQL() splits it.
 */
final class MazeSeed
{
    public const string TABLE_FILE = 'create_mazes_1_table.sql';
    public const string SEED_FILE = 'create_mazes_2_seed.sql';

    private const string TIME = '[0-9]{4}-[0-9]{2}-[0-9]{2} [0-9]{2}:[0-9]{2}:[0-9]{2}';

    /**
     * The file's statements, comment lines taken out.
     *
     * @return list<string>
     */
    public static function statements(string $file): array
    {
        $sql = file_get_contents(dirname(__DIR__, 2) . '/db_schemas/01_mazes/' . $file);
        if ($sql === false) {
            return [];
        }
        $statements = [];
        foreach (explode(';', $sql) as $piece) {
            $lines = array_filter(
                explode("\n", $piece),
                static fn(string $line): bool => !str_starts_with(ltrim($line), '--'),
            );
            $statement = trim(implode("\n", $lines));
            if ($statement !== '') {
                $statements[] = $statement;
            }
        }
        return $statements;
    }

    /**
     * One seed statement as the row it adds, or null if it is not in the
     * one shape the seed is allowed.
     *
     * @return ?array{year: int, slug: string, title: string, body_html: string,
     *     created_at: string, last_featured_at: ?string}
     */
    public static function row(string $statement): ?array
    {
        $pattern = '/\AINSERT IGNORE INTO mazes'
            . ' \(maze_year, slug, title, body_html, created_at, last_featured_at\)'
            . " VALUES \(([0-9]{4}), '([^'\\\\]+)', X'((?:[0-9A-F]{2})+)', X'((?:[0-9A-F]{2})*)',"
            . " '(" . self::TIME . ")', (?:NULL|'(" . self::TIME . ")')\)\z/u";
        if (preg_match($pattern, $statement, $found, PREG_UNMATCHED_AS_NULL) !== 1) {
            return null;
        }
        return [
            'year' => (int) $found[1],
            'slug' => (string) $found[2],
            'title' => (string) hex2bin((string) $found[3]),
            'body_html' => (string) hex2bin((string) $found[4]),
            'created_at' => (string) $found[5],
            'last_featured_at' => $found[6] ?? null,
        ];
    }

    /**
     * Puts every seeded maze into a table made by MazeTables::sqlite().
     */
    public static function load(\PDO $pdo): int
    {
        $insert = $pdo->prepare(
            'INSERT INTO mazes (maze_year, slug, title, body_html, created_at, last_featured_at)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $count = 0;
        foreach (self::statements(self::SEED_FILE) as $statement) {
            $row = self::row($statement);
            if ($row !== null) {
                $insert->execute(array_values($row));
                $count++;
            }
        }
        return $count;
    }
}
