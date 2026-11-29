<?php

declare(strict_types=1);

namespace Tests\Unit;

use Codeception\Test\Unit;
use Maze\DailyJob;
use Maze\Maze;
use Maze\Queue;
use Maze\StaticSite;

class MazeDailyJobTest extends Unit
{
    private \PDO $pdo;
    private string $wwwroot;

    protected function _before(): void
    {
        $this->pdo = MazeTables::sqlite();
        $this->wwwroot = sys_get_temp_dir() . '/maze-daily-' . bin2hex(random_bytes(6));
        mkdir($this->wwwroot, 0700);
        file_put_contents("$this->wwwroot/index.html", 'the old top page');

        $site = new StaticSite($this->wwwroot);
        foreach ([2011 => 'a', 2012 => 'b'] as $year => $slug) {
            $created = "$year-03-29 09:12:15";
            $maze_id = MazeTables::add($this->pdo, $year, $slug, $created, $created);
            $site->writeMaze(new Maze($maze_id, $year, $slug, $slug, '', $created, $created), "page of $slug");
        }
    }

    protected function _after(): void
    {
        TempFolder::remove($this->wwwroot);
    }

    private function runAt(string $when): string
    {
        $queue = new Queue($this->pdo, new \DateTimeImmutable($when, new \DateTimeZone('UTC')));
        return (new DailyJob($queue, new StaticSite($this->wwwroot)))->run();
    }

    private function top(): string
    {
        return (string) file_get_contents("$this->wwwroot/index.html");
    }

    public function testCopiesTodaysMazeToTheTop(): void
    {
        $this->assertSame('top page is /2011/a/', $this->runAt('2026-12-01 00:10:00'));
        $this->assertSame('page of a', $this->top());
    }

    public function testSecondRunSameDayChangesNothing(): void
    {
        $this->runAt('2026-12-01 00:10:00');
        $rows = MazeTables::rows($this->pdo);

        $this->assertSame('top page is /2011/a/', $this->runAt('2026-12-01 01:10:00'));
        $this->assertSame('top page is /2011/a/', $this->runAt('2026-12-01 23:10:00'));

        $this->assertSame('page of a', $this->top());
        $this->assertSame($rows, MazeTables::rows($this->pdo));
    }

    public function testEmptyTableLeavesTopAlone(): void
    {
        $this->pdo->exec('DELETE FROM mazes');

        $this->assertSame('no mazes', $this->runAt('2026-12-01 00:10:00'));
        $this->assertSame('the old top page', $this->top());
    }

    public function testMissingPageLeavesTopAloneAndSaysSo(): void
    {
        unlink("$this->wwwroot/2011/a/index.html");

        $this->assertSame(
            'page for /2011/a/ is missing: rebuild mazes',
            $this->runAt('2026-12-01 00:10:00'),
        );
        $this->assertSame('the old top page', $this->top());
        // The day's maze is picked all the same, and stays picked.
        $this->assertSame(
            'page for /2011/a/ is missing: rebuild mazes',
            $this->runAt('2026-12-01 05:10:00'),
        );
    }

    public function testNextDayMovesOn(): void
    {
        $this->runAt('2026-12-01 00:10:00');

        $this->assertSame('top page is /2012/b/', $this->runAt('2026-12-02 00:10:00'));
        $this->assertSame('page of b', $this->top());
        $this->assertSame('top page is /2011/a/', $this->runAt('2026-12-03 00:10:00'));
    }
}
