<?php

declare(strict_types=1);

namespace Tests\Unit;

use Codeception\Test\Unit;
use Maze\EBadMazeFile;
use Maze\Importer;

/**
 * On an in-memory SQLite, as LoginThrottleTest is: Importer keeps its SQL
 * portable for that.
 */
class MazeImporterTest extends Unit
{
    private \PDO $pdo;

    protected function _before(): void
    {
        $this->pdo = MazeTables::sqlite();
    }

    /**
     * @param array<string, mixed> $changes
     * @return array<string, mixed>
     */
    private static function maze(string $slug, array $changes = []): array
    {
        return array_merge([
            'year' => 2011,
            'slug' => $slug,
            'title' => "Maze $slug",
            'created' => '2011-03-29 09:12:15',
            'last_featured' => '2011-03-29 09:12:15',
            'body_html' => "<p>$slug; it has a semicolon</p>\n",
        ], $changes);
    }

    /**
     * @param list<mixed> $mazes
     */
    private static function file(array $mazes): string
    {
        return json_encode($mazes, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    }

    /**
     * @return list<string>
     */
    private function slugs(): array
    {
        $slugs = [];
        foreach (MazeTables::rows($this->pdo) as $row) {
            $slugs[] = is_string($row['slug']) ? $row['slug'] : '';
        }
        return $slugs;
    }

    /**
     * @param list<mixed> $mazes
     */
    private function assertRefused(array $mazes, string $says): void
    {
        $before = MazeTables::rows($this->pdo);
        try {
            (new Importer($this->pdo))->import(self::file($mazes));
            $this->fail('The file was imported.');
        } catch (EBadMazeFile $e) {
            $this->assertStringContainsString($says, $e->getMessage());
        }
        $this->assertSame($before, MazeTables::rows($this->pdo), 'the table changed');
    }

    public function testAddsEveryMazeOnFirstImport(): void
    {
        $result = (new Importer($this->pdo))->import(self::file([self::maze('a'), self::maze('b')]));

        $this->assertSame([2, 0, 0], [$result->added, $result->updated, $result->removed]);
        $rows = MazeTables::rows($this->pdo);
        $this->assertCount(2, $rows);
        $this->assertSame(2011, $rows[0]['maze_year']);
        $this->assertSame('a', $rows[0]['slug']);
        $this->assertSame('Maze a', $rows[0]['title']);
        $this->assertSame("<p>a; it has a semicolon</p>\n", $rows[0]['body_html']);
        $this->assertSame('2011-03-29 09:12:15', $rows[0]['created_at']);
        $this->assertSame('2011-03-29 09:12:15', $rows[0]['last_featured_at']);
    }

    public function testSecondImportOfSameFileChangesNothing(): void
    {
        $file = self::file([self::maze('a'), self::maze('b')]);
        (new Importer($this->pdo))->import($file);
        $before = MazeTables::rows($this->pdo);

        $result = (new Importer($this->pdo))->import($file);

        $this->assertSame([0, 0, 0], [$result->added, $result->updated, $result->removed]);
        $this->assertSame($before, MazeTables::rows($this->pdo));
    }

    public function testChangedWordsUpdateButKeepLastFeatured(): void
    {
        (new Importer($this->pdo))->import(self::file([self::maze('a'), self::maze('b')]));
        $this->pdo->exec("UPDATE mazes SET last_featured_at = '2026-12-01 00:10:00' WHERE slug = 'a'");

        $result = (new Importer($this->pdo))->import(self::file([
            self::maze('a', [
                'title' => 'New title',
                'body_html' => '<p>new words</p>',
                'created' => '2011-03-30 00:00:00',
                'last_featured' => '2011-03-30 00:00:00',
            ]),
            self::maze('b'),
        ]));

        $this->assertSame([0, 1, 0], [$result->added, $result->updated, $result->removed]);
        $row = MazeTables::rows($this->pdo)[0];
        $this->assertSame(1, $row['maze_id']);
        $this->assertSame('New title', $row['title']);
        $this->assertSame('<p>new words</p>', $row['body_html']);
        $this->assertSame('2011-03-30 00:00:00', $row['created_at']);
        $this->assertSame('2026-12-01 00:10:00', $row['last_featured_at']);
    }

    public function testEachChangedFieldAloneCountsAsAnUpdate(): void
    {
        $changes = [
            ['title' => 'Other'],
            ['body_html' => '<p>other</p>'],
            ['created' => '2011-04-01 00:00:00'],
        ];
        foreach ($changes as $change) {
            $pdo = MazeTables::sqlite();
            (new Importer($pdo))->import(self::file([self::maze('a')]));
            $result = (new Importer($pdo))->import(self::file([self::maze('a', $change)]));
            $this->assertSame(1, $result->updated, (string) array_key_first($change));
        }
    }

    public function testMazeGoneFromFileIsRemoved(): void
    {
        (new Importer($this->pdo))->import(self::file([self::maze('a'), self::maze('b'), self::maze('c')]));

        $result = (new Importer($this->pdo))->import(self::file([self::maze('a'), self::maze('c')]));

        $this->assertSame([0, 0, 1], [$result->added, $result->updated, $result->removed]);
        $this->assertSame(['a', 'c'], $this->slugs());
    }

    public function testMazeWithoutLastFeaturedIsNeverFeatured(): void
    {
        $absent = self::maze('a');
        unset($absent['last_featured']);

        (new Importer($this->pdo))->import(self::file([$absent, self::maze('b', ['last_featured' => null])]));

        $rows = MazeTables::rows($this->pdo);
        $this->assertNull($rows[0]['last_featured_at']);
        $this->assertNull($rows[1]['last_featured_at']);
    }

    public function testSameSlugInAnotherYearIsAnotherMaze(): void
    {
        $result = (new Importer($this->pdo))->import(
            self::file([self::maze('a'), self::maze('a', ['year' => 2012])])
        );

        $this->assertSame(2, $result->added);
    }

    public function testTakesTheYearAsNumberOrText(): void
    {
        (new Importer($this->pdo))->import(self::file([self::maze('a', ['year' => '2012'])]));

        $this->assertSame(2012, MazeTables::rows($this->pdo)[0]['maze_year']);
    }

    public function testTakesASlugInJapanese(): void
    {
        (new Importer($this->pdo))->import(self::file([self::maze('七夕-2015')]));

        $this->assertSame(['七夕-2015'], $this->slugs());
    }

    public function testRefusesSlugWithSlashOrDots(): void
    {
        (new Importer($this->pdo))->import(self::file([self::maze('kept')]));

        foreach (['../x', 'a/b', '.', '..', '', '-a', 'a b', 'A', 'a.b', "a\n", 'a\\b', 7, null] as $slug) {
            $this->assertRefused([self::maze('ok'), self::maze('x', ['slug' => $slug])], 'Maze 2 has a slug');
        }
        $this->assertRefused([self::maze(str_repeat('a', 191))], 'Maze 1 has a slug');
    }

    public function testRefusesBadYear(): void
    {
        foreach (['20111', 'abcd', 20111, 1899, 2100, '2011 ', "2011\n", '', null, 20.11] as $year) {
            $this->assertRefused([self::maze('a', ['year' => $year])], 'Maze 1 has a year');
        }
    }

    public function testRefusesMissingTitleBodyOrTimes(): void
    {
        $this->assertRefused([self::maze('a', ['title' => ' '])], 'Maze 1 (2011/a) has no title');
        $this->assertRefused([self::maze('a', ['title' => 5])], 'has no title');
        $this->assertRefused([self::maze('a', ['body_html' => null])], 'has no body_html');
        foreach (['2011-03-29', '2011-02-30 00:00:00', '2011-03-29T09:12:15', 'yesterday', 5, null] as $time) {
            $this->assertRefused([self::maze('a', ['created' => $time])], 'has a created time');
        }
        $this->assertRefused([self::maze('a', ['last_featured' => 'soon'])], 'has a last_featured time');
    }

    public function testRefusesDuplicateYearAndSlug(): void
    {
        $this->assertRefused(
            [self::maze('a'), self::maze('b'), self::maze('a')],
            'Maze 3 (2011/a) is in the file twice',
        );
    }

    public function testRefusesJsonThatIsNotAList(): void
    {
        $before = MazeTables::rows($this->pdo);
        foreach (['{"a": 1}', '"mazes"', '7', 'null', '', '[1, 2'] as $json) {
            try {
                (new Importer($this->pdo))->import($json);
                $this->fail("Imported: $json");
            } catch (EBadMazeFile $e) {
                $this->assertStringStartsWith('The mazes file', $e->getMessage());
            }
        }
        $this->assertRefused(['a maze'], 'Maze 1 is not a record');
        $this->assertSame($before, MazeTables::rows($this->pdo));
    }

    public function testBadFileLeavesTableAsItWas(): void
    {
        (new Importer($this->pdo))->import(self::file([self::maze('kept')]));

        $this->assertRefused([self::maze('new'), self::maze('x', ['year' => 'abcd'])], 'Maze 2 has a year');
        $this->assertSame(['kept'], $this->slugs());
    }

    public function testTheRealFileImports(): void
    {
        $json = file_get_contents(dirname(__DIR__, 2) . '/mazes/mazes.json');
        $this->assertIsString($json);

        $result = (new Importer($this->pdo))->import($json);

        $this->assertSame([152, 0, 0], [$result->added, $result->updated, $result->removed]);
        $rows = MazeTables::rows($this->pdo);
        $this->assertSame('hello-world', $rows[0]['slug']);
        $this->assertSame($rows[0]['created_at'], $rows[0]['last_featured_at']);
    }

    public function testFailedWriteLeavesTableAsItWas(): void
    {
        (new Importer($this->pdo))->import(self::file([self::maze('kept')]));
        $before = MazeTables::rows($this->pdo);
        // A write that fails part-way: the first maze is in, the second is refused.
        $this->pdo->exec(
            "CREATE TRIGGER no_second BEFORE INSERT ON mazes WHEN NEW.slug = 'second'
             BEGIN SELECT RAISE(ABORT, 'refused'); END"
        );

        try {
            (new Importer($this->pdo))->import(self::file([self::maze('first'), self::maze('second')]));
            $this->fail('The import went through.');
        } catch (\PDOException) {
            $this->assertFalse($this->pdo->inTransaction());
        }
        $this->assertSame($before, MazeTables::rows($this->pdo));
    }
}
