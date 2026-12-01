<?php

declare(strict_types=1);

namespace Tests\Unit;

use Codeception\Test\Unit;
use Maze\Maze;

/**
 * The 152 mazes from WordPress, as the migration a new install applies
 * (db_schemas/01_mazes/). The site splits a migration on every semicolon,
 * so the maze text is hex, and these tests read the file the same way.
 */
class MazeSeedTest extends Unit
{
    public function testTableFileIsOneStatementThatNeverFailsOnAnExistingTable(): void
    {
        $statements = MazeSeed::statements(MazeSeed::TABLE_FILE);

        $this->assertCount(1, $statements);
        $this->assertStringStartsWith('CREATE TABLE IF NOT EXISTS `mazes` (', $statements[0]);
    }

    public function testSeedHasOneInsertPerMaze(): void
    {
        $statements = MazeSeed::statements(MazeSeed::SEED_FILE);

        $this->assertCount(152, $statements);
        foreach ($statements as $number => $statement) {
            $this->assertNotNull(MazeSeed::row($statement), "statement $number is not a seed insert");
        }
    }

    public function testEveryYearAndSlugCanBeAnAddress(): void
    {
        $seen = [];
        foreach (MazeSeed::statements(MazeSeed::SEED_FILE) as $statement) {
            $row = MazeSeed::row($statement);
            $this->assertNotNull($row);
            $key = $row['year'] . '/' . $row['slug'];
            $this->assertMatchesRegularExpression(Maze::YEAR_PATTERN, (string) $row['year'], $key);
            $this->assertMatchesRegularExpression(Maze::SLUG_PATTERN, $row['slug'], $key);
            $this->assertArrayNotHasKey($key, $seen, "$key is seeded twice");
            $seen[$key] = true;
        }
    }

    public function testTitlesAndBodiesAreUtf8(): void
    {
        $rows = array_map(MazeSeed::row(...), MazeSeed::statements(MazeSeed::SEED_FILE));

        foreach ($rows as $row) {
            $this->assertNotNull($row);
            $this->assertTrue(mb_check_encoding($row['title'], 'UTF-8'), $row['slug']);
            $this->assertTrue(mb_check_encoding($row['body_html'], 'UTF-8'), $row['slug']);
            $this->assertNotSame('', trim($row['title']), $row['slug']);
        }
        $first = $rows[0] ?? null;
        $this->assertNotNull($first);
        $this->assertSame('hello-world', $first['slug']);
        $this->assertSame('Hello world!', $first['title']);
        $this->assertStringStartsWith('<figure class="maze">', $first['body_html']);
    }
}
