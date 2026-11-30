<?php

declare(strict_types=1);

namespace Tests\Unit;

/**
 * An in-memory SQLite holding the `mazes` table, for the Maze\ tests.
 * The columns are db_schemas/01_mazes/create_mazes_1_table.sql in SQLite's words.
 */
final class MazeTables
{
    public static function sqlite(): \PDO
    {
        $pdo = new \PDO('sqlite::memory:');
        self::createIn($pdo);
        return $pdo;
    }

    /**
     * Makes the table in a connection the test built itself.
     */
    public static function createIn(\PDO $pdo): void
    {
        $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
        $pdo->exec(
            "CREATE TABLE mazes (
                maze_id INTEGER PRIMARY KEY AUTOINCREMENT,
                maze_year INTEGER NOT NULL,
                slug TEXT NOT NULL,
                title TEXT NOT NULL,
                body_html TEXT NOT NULL,
                created_at TEXT NOT NULL,
                last_featured_at TEXT DEFAULT NULL,
                UNIQUE (maze_year, slug)
            )"
        );
    }

    /**
     * Adds one maze and returns its id.
     */
    public static function add(
        \PDO $pdo,
        int $year,
        string $slug,
        string $created_at,
        ?string $last_featured_at,
        string $title = '',
        string $body_html = '<p>body</p>',
    ): int {
        $insert = $pdo->prepare(
            'INSERT INTO mazes (maze_year, slug, title, body_html, created_at, last_featured_at)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $insert->execute([$year, $slug, $title === '' ? $slug : $title, $body_html, $created_at, $last_featured_at]);
        return (int) $pdo->lastInsertId();
    }

    /**
     * Every row, oldest id first.
     *
     * @return list<array<string, mixed>>
     */
    public static function rows(\PDO $pdo): array
    {
        $rows = [];
        $statement = $pdo->query('SELECT * FROM mazes ORDER BY maze_id');
        if ($statement === false) {
            return [];
        }
        foreach ($statement->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            if (is_array($row)) {
                /** @var array<string, mixed> $row */
                $rows[] = $row;
            }
        }
        return $rows;
    }
}
