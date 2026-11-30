<?php

declare(strict_types=1);

namespace Maze;

/**
 * The `mazes` table for one maze at a time: add one, find one, list them.
 * (Maze\Queue owns the order they are featured in.)
 */
final readonly class Store
{
    private const string COLUMNS = 'maze_id, maze_year, slug, title, body_html, created_at, last_featured_at';

    public function __construct(private \PDO $pdo)
    {
    }

    /**
     * Adds a maze that has never been featured, so the daily job picks it next.
     *
     * @return ?int the new maze's id, or null if a maze is already at that
     *         year and slug, and then nothing was written
     */
    public function add(int $year, string $slug, string $title, string $body_html, string $created_at): ?int
    {
        if ($this->has($year, $slug)) {
            return null;
        }
        try {
            $insert = $this->pdo->prepare(
                'INSERT INTO mazes (maze_year, slug, title, body_html, created_at)
                 VALUES (:maze_year, :slug, :title, :body_html, :created_at)'
            );
            $insert->execute([
                ':maze_year' => $year,
                ':slug' => $slug,
                ':title' => $title,
                ':body_html' => $body_html,
                ':created_at' => $created_at,
            ]);
        } catch (\PDOException $e) {
            // Another request may have added it since has() looked. The table's
            // unique key refused this one, and asking again says so in any
            // database's words.
            if ($this->has($year, $slug)) {
                return null;
            }
            throw $e;
        }
        return (int) $this->pdo->lastInsertId();
    }

    public function find(int $maze_id): ?Maze
    {
        return $this->mazes('SELECT ' . self::COLUMNS . ' FROM mazes WHERE maze_id = :maze_id', [
            ':maze_id' => $maze_id,
        ])[0] ?? null;
    }

    /**
     * @return list<Maze> every maze, the latest create time first
     */
    public function newestFirst(): array
    {
        return $this->mazes('SELECT ' . self::COLUMNS . ' FROM mazes ORDER BY created_at DESC, maze_id DESC', []);
    }

    /**
     * Asks the table each time: another request can add the maze between
     * two calls, so the first answer does not settle the second.
     *
     * @phpstan-impure
     */
    private function has(int $year, string $slug): bool
    {
        $found = $this->pdo->prepare('SELECT 1 FROM mazes WHERE maze_year = :maze_year AND slug = :slug');
        $found->execute([':maze_year' => $year, ':slug' => $slug]);
        return $found->fetchColumn() !== false;
    }

    /**
     * @param array<string, int|string> $params
     * @return list<Maze>
     */
    private function mazes(string $sql, array $params): array
    {
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);
        $mazes = [];
        foreach ($statement->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            if (is_array($row)) {
                /** @var array<string, mixed> $row */
                $mazes[] = Maze::fromRow($row);
            }
        }
        return $mazes;
    }
}
