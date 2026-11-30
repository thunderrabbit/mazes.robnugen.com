<?php

declare(strict_types=1);

namespace Tests\Unit;

use Codeception\Test\Unit;
use Maze\Store;

/**
 * On an in-memory SQLite, as the other Maze tests are.
 */
class MazeStoreTest extends Unit
{
    private \PDO $pdo;

    protected function _before(): void
    {
        $this->pdo = MazeTables::sqlite();
    }

    public function testAddStoresTheMazeNeverFeatured(): void
    {
        $maze_id = new Store($this->pdo)->add(2026, 'new-one', 'New one', "<p>x</p>\n", '2026-11-30 00:00:00');

        $this->assertSame([[
            'maze_id' => 1,
            'maze_year' => 2026,
            'slug' => 'new-one',
            'title' => 'New one',
            'body_html' => "<p>x</p>\n",
            'created_at' => '2026-11-30 00:00:00',
            'last_featured_at' => null,
        ]], MazeTables::rows($this->pdo));
        $this->assertSame(1, $maze_id);
    }

    public function testAddGivesTheIdOfTheMazeItAdded(): void
    {
        $store = new Store($this->pdo);
        $store->add(2026, 'first', 'First', '', '2026-11-29 00:00:00');

        $maze_id = $store->add(2026, 'second', 'Second', '', '2026-11-30 00:00:00');

        $this->assertNotNull($maze_id);
        $this->assertSame('second', $store->find($maze_id)?->slug);
    }

    public function testAddRefusesAYearAndSlugAlreadyThere(): void
    {
        $store = new Store($this->pdo);
        $store->add(2026, 'new-one', 'New one', '', '2026-11-30 00:00:00');

        $this->assertNull($store->add(2026, 'new-one', 'Another', '', '2026-12-01 00:00:00'));

        $this->assertSame(['New one'], array_column(MazeTables::rows($this->pdo), 'title'));
    }

    public function testTheSameSlugInAnotherYearIsAnotherMaze(): void
    {
        $store = new Store($this->pdo);
        $store->add(2026, 'new-one', 'New one', '', '2026-11-30 00:00:00');

        $this->assertSame(2, $store->add(2027, 'new-one', 'Next year', '', '2027-01-01 00:00:00'));
    }

    public function testAddRefusesWhenAnotherRequestGotThereFirst(): void
    {
        // The rival row appears after add() has looked and before it writes,
        // so only the table's unique key can catch it.
        $pdo = new BeforeInsertPdo(static function (\PDO $pdo): void {
            $pdo->exec(
                "INSERT INTO mazes (maze_year, slug, title, body_html, created_at)
                 VALUES (2026, 'new-one', 'Rival', '', '2026-11-30 00:00:00')"
            );
        });
        MazeTables::createIn($pdo);

        $this->assertNull(new Store($pdo)->add(2026, 'new-one', 'Mine', '', '2026-11-30 00:00:00'));

        $this->assertSame(['Rival'], array_column(MazeTables::rows($pdo), 'title'));
    }

    public function testAnErrorThatIsNotADuplicateIsNotSwallowed(): void
    {
        $pdo = new BeforeInsertPdo(static function (): void {
            throw new \PDOException('the server has gone away');
        });
        MazeTables::createIn($pdo);

        $this->expectExceptionMessage('the server has gone away');
        new Store($pdo)->add(2026, 'new-one', 'Mine', '', '2026-11-30 00:00:00');
    }

    public function testFindGivesNullForAnIdNotThere(): void
    {
        $this->assertNull(new Store($this->pdo)->find(7));
    }

    public function testNewestFirstOrdersByCreateTimeThenId(): void
    {
        MazeTables::add($this->pdo, 2011, 'old', '2011-03-29 09:12:15', null);
        MazeTables::add($this->pdo, 2026, 'new-a', '2026-11-30 00:00:00', null);
        MazeTables::add($this->pdo, 2026, 'new-b', '2026-11-30 00:00:00', '2026-12-01 00:00:00');
        MazeTables::add($this->pdo, 2015, 'middle', '2015-07-07 10:00:00', null);

        $slugs = array_map(static fn(\Maze\Maze $maze): string => $maze->slug, new Store($this->pdo)->newestFirst());

        $this->assertSame(['new-b', 'new-a', 'middle', 'old'], $slugs);
    }
}
