<?php

declare(strict_types=1);

namespace Maze;

/**
 * The order mazes are featured in, and the maze of the day.
 *
 * Every maze has a "last featured" time. The next one featured is a maze
 * never featured, if there is one, and otherwise the one featured longest
 * ago. Featuring a maze stamps it with now, which moves it from the front
 * of the line to the back: the ring only rotates, so prev and next on a
 * maze's page stay right until a maze is added or removed.
 *
 * The day is the UTC day. A maze is stamped only when the day has none,
 * so a second run that day, or a rebuild, changes nothing, and a day with
 * no run skips no maze.
 */
final class Queue
{
    private const string TIME_FORMAT = 'Y-m-d H:i:s';

    private const string COLUMNS = 'maze_id, maze_year, slug, title, body_html, created_at, last_featured_at';

    private readonly \DateTimeImmutable $now;

    public function __construct(private readonly \PDO $pdo, \DateTimeImmutable $now)
    {
        $this->now = $now->setTimezone(new \DateTimeZone('UTC'));
    }

    /**
     * Every maze, oldest "last featured" first, the never-featured last.
     *
     * @return list<Maze>
     */
    public function inRingOrder(): array
    {
        return $this->mazes(
            'SELECT ' . self::COLUMNS . ' FROM mazes
              ORDER BY (last_featured_at IS NULL), last_featured_at, created_at, maze_id',
            [],
        );
    }

    /**
     * The maze already featured on this UTC day, or null. It only looks:
     * a page that shows today's maze on a GET asks this, not today().
     */
    public function featuredToday(): ?Maze
    {
        $day_start = $this->now->setTime(0, 0);
        $featured_today = $this->mazes(
            'SELECT ' . self::COLUMNS . ' FROM mazes
              WHERE last_featured_at >= :day_start AND last_featured_at < :next_day_start
              ORDER BY last_featured_at DESC, maze_id DESC LIMIT 1',
            [
                ':day_start' => $day_start->format(self::TIME_FORMAT),
                ':next_day_start' => $day_start->modify('+1 day')->format(self::TIME_FORMAT),
            ],
        );
        return $featured_today[0] ?? null;
    }

    /**
     * Today's maze, picking and stamping one if this UTC day has none.
     * Null when there are no mazes.
     */
    public function today(): ?Maze
    {
        $featured_today = $this->featuredToday();
        if ($featured_today !== null) {
            return $featured_today;
        }

        $due = $this->mazes(
            'SELECT ' . self::COLUMNS . ' FROM mazes
              ORDER BY (last_featured_at IS NOT NULL), last_featured_at, created_at, maze_id LIMIT 1',
            [],
        );
        if ($due === []) {
            return null;
        }

        $maze = $due[0];
        $stamp = $this->now->format(self::TIME_FORMAT);
        $update = $this->pdo->prepare('UPDATE mazes SET last_featured_at = :now WHERE maze_id = :maze_id');
        $update->execute([':now' => $stamp, ':maze_id' => $maze->maze_id]);

        return new Maze(
            $maze->maze_id,
            $maze->year,
            $maze->slug,
            $maze->title,
            $maze->body_html,
            $maze->created_at,
            $stamp,
        );
    }

    /**
     * @param array<string, string> $params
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
