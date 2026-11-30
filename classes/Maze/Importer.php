<?php

declare(strict_types=1);

namespace Maze;

/**
 * Makes the `mazes` table match the mazes file (mazes/mazes.json).
 *
 * The whole file is checked before anything is written, and the writes are
 * one transaction, so a bad file leaves the table as it was.
 *
 * A maze is known by its year and slug. A new one is added, a changed one
 * has its title, body and create time updated, and one no longer in the
 * file is removed. An existing maze's "last featured" time is never
 * touched: the file's value is only where a new maze starts.
 */
final readonly class Importer
{
    private const string TIME_FORMAT = 'Y-m-d H:i:s';

    public function __construct(private \PDO $pdo)
    {
    }

    /**
     * @throws EBadMazeFile
     */
    public function import(string $json): ImportResult
    {
        $wanted = self::read($json);

        $this->pdo->beginTransaction();
        try {
            $result = $this->sync($wanted);
            $this->pdo->commit();
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
        return $result;
    }

    /**
     * @param array<string, array{year: int, slug: string, title: string, body_html: string,
     *     created: string, last_featured: ?string}> $wanted keyed by "year/slug"
     */
    private function sync(array $wanted): ImportResult
    {
        $existing = [];
        $rows = $this->pdo->query(
            'SELECT maze_id, maze_year, slug, title, body_html, created_at, last_featured_at FROM mazes'
        );
        if ($rows === false) {
            throw new \RuntimeException('Could not read the mazes table.');
        }
        foreach ($rows->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            if (!is_array($row)) {
                continue;
            }
            /** @var array<string, mixed> $row */
            $maze = Maze::fromRow($row);
            $existing[$maze->year . '/' . $maze->slug] = $maze;
        }

        $insert = $this->pdo->prepare(
            'INSERT INTO mazes (maze_year, slug, title, body_html, created_at, last_featured_at)
             VALUES (:maze_year, :slug, :title, :body_html, :created_at, :last_featured_at)'
        );
        $update = $this->pdo->prepare(
            'UPDATE mazes SET title = :title, body_html = :body_html, created_at = :created_at
              WHERE maze_id = :maze_id'
        );
        $delete = $this->pdo->prepare('DELETE FROM mazes WHERE maze_id = :maze_id');

        $added = 0;
        $updated = 0;
        foreach ($wanted as $key => $item) {
            $maze = $existing[$key] ?? null;
            if ($maze === null) {
                $insert->execute([
                    ':maze_year' => $item['year'],
                    ':slug' => $item['slug'],
                    ':title' => $item['title'],
                    ':body_html' => $item['body_html'],
                    ':created_at' => $item['created'],
                    ':last_featured_at' => $item['last_featured'],
                ]);
                $added++;
                continue;
            }
            $same = $maze->title === $item['title']
                && $maze->body_html === $item['body_html']
                && $maze->created_at === $item['created'];
            if (!$same) {
                $update->execute([
                    ':title' => $item['title'],
                    ':body_html' => $item['body_html'],
                    ':created_at' => $item['created'],
                    ':maze_id' => $maze->maze_id,
                ]);
                $updated++;
            }
        }

        $removed = 0;
        foreach ($existing as $key => $maze) {
            if (!array_key_exists($key, $wanted)) {
                $delete->execute([':maze_id' => $maze->maze_id]);
                $removed++;
            }
        }

        return new ImportResult($added, $updated, $removed);
    }

    /**
     * @return array<string, array{year: int, slug: string, title: string, body_html: string,
     *     created: string, last_featured: ?string}> keyed by "year/slug"
     * @throws EBadMazeFile
     */
    private static function read(string $json): array
    {
        try {
            $list = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new EBadMazeFile('The mazes file is not valid JSON.');
        }
        if (!is_array($list) || !array_is_list($list)) {
            throw new EBadMazeFile('The mazes file must be a list of mazes.');
        }

        $mazes = [];
        foreach ($list as $index => $item) {
            $number = $index + 1;
            if (!is_array($item)) {
                throw new EBadMazeFile("Maze $number is not a record.");
            }
            $year = $item['year'] ?? null;
            $year = is_int($year) ? (string) $year : $year;
            if (!is_string($year) || preg_match(Maze::YEAR_PATTERN, $year) !== 1) {
                throw new EBadMazeFile("Maze $number has a year that is not four digits.");
            }
            $slug = $item['slug'] ?? null;
            if (!is_string($slug) || preg_match(Maze::SLUG_PATTERN, $slug) !== 1) {
                throw new EBadMazeFile(
                    "Maze $number has a slug that is not lower-case letters, digits and hyphens."
                );
            }
            $title = $item['title'] ?? null;
            if (!is_string($title) || trim($title) === '') {
                throw new EBadMazeFile("Maze $number ($year/$slug) has no title.");
            }
            $body_html = $item['body_html'] ?? null;
            if (!is_string($body_html)) {
                throw new EBadMazeFile("Maze $number ($year/$slug) has no body_html.");
            }
            $created = $item['created'] ?? null;
            if (!self::isTime($created)) {
                throw new EBadMazeFile("Maze $number ($year/$slug) has a created time that is not Y-m-d H:i:s.");
            }
            $last_featured = $item['last_featured'] ?? null;
            if ($last_featured !== null && !self::isTime($last_featured)) {
                throw new EBadMazeFile(
                    "Maze $number ($year/$slug) has a last_featured time that is not Y-m-d H:i:s."
                );
            }
            $key = $year . '/' . $slug;
            if (array_key_exists($key, $mazes)) {
                throw new EBadMazeFile("Maze $number ($key) is in the file twice.");
            }
            $mazes[$key] = [
                // @infection-ignore-all The shape promises an int. Both databases store
                // the same year from "2011" as from 2011, so no test can tell.
                'year' => (int) $year,
                'slug' => $slug,
                'title' => $title,
                'body_html' => $body_html,
                'created' => $created,
                'last_featured' => $last_featured,
            ];
        }
        return $mazes;
    }

    /**
     * @phpstan-assert-if-true string $value
     */
    private static function isTime(mixed $value): bool
    {
        if (!is_string($value)) {
            return false;
        }
        $time = \DateTimeImmutable::createFromFormat(self::TIME_FORMAT, $value, new \DateTimeZone('UTC'));
        return $time !== false && $time->format(self::TIME_FORMAT) === $value;
    }
}
