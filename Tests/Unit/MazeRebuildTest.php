<?php

declare(strict_types=1);

namespace Tests\Unit;

use Codeception\Test\Unit;
use Maze\PageRenderer;
use Maze\Queue;
use Maze\Rebuild;
use Maze\RebuildResult;
use Maze\StaticSite;

/**
 * The whole rebuild: SQLite for the table, a temp folder for wwwroot, and
 * the real templates.
 */
class MazeRebuildTest extends Unit
{
    private \PDO $pdo;
    private string $wwwroot;

    protected function _before(): void
    {
        $_SESSION = [\Security\CSRFProtectaroo::FIELD => 'token-for-template-tests'];
        $this->pdo = MazeTables::sqlite();
        $this->wwwroot = sys_get_temp_dir() . '/maze-rebuild-' . bin2hex(random_bytes(6));
        mkdir($this->wwwroot, 0700);
    }

    protected function _after(): void
    {
        unset($_SESSION);
        TempFolder::remove($this->wwwroot);
    }

    /**
     * Puts mazes in the table. a, b and c are from 2011, 2012 and 2015.
     *
     * @param list<string> $slugs
     */
    private function fill(array $slugs = ['c', 'a', 'b']): void
    {
        $years = ['a' => 2011, 'b' => 2012, 'c' => 2015];
        foreach ($slugs as $slug) {
            $created = $years[$slug] . '-03-29 09:12:15';
            $body = "<p>words of $slug</p>\n";
            MazeTables::add($this->pdo, $years[$slug], $slug, $created, $created, "Maze $slug", $body);
        }
    }

    private function rebuild(string $now = '2026-12-01 00:10:00'): RebuildResult
    {
        $config = TestSettings::at(dirname(__DIR__, 2));
        $rebuild = new Rebuild(
            new Queue($this->pdo, new \DateTimeImmutable($now, new \DateTimeZone('UTC'))),
            new PageRenderer($config, new \Security\CSRFProtectaroo(new \Mlaphp\Request())),
            new StaticSite($this->wwwroot),
        );
        return $rebuild->run();
    }

    private function page(string $path): string
    {
        $html = file_get_contents($this->wwwroot . $path . 'index.html');
        $this->assertIsString($html, "no page at $path");
        return $html;
    }

    public function testWritesEveryMazeAndTheTopPage(): void
    {
        $this->fill();

        $result = $this->rebuild();

        $this->assertSame(3, $result->pages_written);
        $this->assertSame([], $result->pages_removed);
        $this->assertSame('/2011/a/', $result->top_path);
        $this->assertSame(['2011', '2012', '2015', 'index.html'], TempFolder::names($this->wwwroot));
        $this->assertStringContainsString('<h1>Maze a</h1>', $this->page('/2011/a/'));
        $this->assertStringContainsString('<p>words of b</p>', $this->page('/2012/b/'));
        $this->assertStringContainsString('<h1>Maze c</h1>', $this->page('/2015/c/'));
        $this->assertSame($this->page('/2011/a/'), $this->page('/'));
    }

    public function testEachPageLinksItsRingNeighbours(): void
    {
        $this->fill();
        $this->rebuild();

        $links = [
            '/2011/a/' => ['/2015/c/', '/2012/b/'],
            '/2012/b/' => ['/2011/a/', '/2015/c/'],
            '/2015/c/' => ['/2012/b/', '/2011/a/'],
        ];
        foreach ($links as $path => [$prev, $next]) {
            $html = $this->page($path);
            $this->assertStringContainsString('<a href="' . $prev . '" rel="prev">', $html, $path);
            $this->assertStringContainsString('<a href="' . $next . '" rel="next">', $html, $path);
        }
    }

    public function testSecondRunSameDayKeepsTheTopMaze(): void
    {
        $this->fill();
        $this->rebuild('2026-12-01 00:10:00');
        $pages = TempFolder::tree($this->wwwroot);

        $result = $this->rebuild('2026-12-01 15:00:00');

        $this->assertSame('/2011/a/', $result->top_path);
        $this->assertSame($pages, TempFolder::tree($this->wwwroot));
    }

    public function testNextDaysRunMovesTheTopPageOn(): void
    {
        $this->fill();
        $this->rebuild('2026-12-01 00:10:00');

        $result = $this->rebuild('2026-12-02 00:10:00');

        $this->assertSame('/2012/b/', $result->top_path);
        $this->assertSame($this->page('/2012/b/'), $this->page('/'));
        // Its neighbours are as they were: featuring only rotates the ring.
        $this->assertStringContainsString('<a href="/2011/a/" rel="prev">', $this->page('/'));
    }

    public function testWordsChangedInTheTableReachThePageAndTheTopPage(): void
    {
        $this->fill();
        $this->rebuild();
        $this->pdo->exec("UPDATE mazes SET body_html = REPLACE(body_html, 'words', 'new words')");

        $result = $this->rebuild('2026-12-01 09:00:00');

        $this->assertSame(3, $result->pages_written);
        $this->assertStringContainsString('<p>new words of a</p>', $this->page('/'));
        $this->assertStringContainsString('<p>new words of c</p>', $this->page('/2015/c/'));
    }

    public function testMazeRemovedFromTheTableLosesItsPage(): void
    {
        $this->fill();
        $this->rebuild();
        $this->pdo->exec("DELETE FROM mazes WHERE slug = 'b'");

        $result = $this->rebuild('2026-12-01 09:00:00');

        $this->assertSame(2, $result->pages_written);
        $this->assertSame(['2012/b/index.html'], $result->pages_removed);
        $this->assertSame(['2011', '2015', 'index.html'], TempFolder::names($this->wwwroot));
        $this->assertStringContainsString('<a href="/2015/c/" rel="next">', $this->page('/2011/a/'));
    }

    public function testNoMazesLeavesTheTopPageAlone(): void
    {
        file_put_contents("$this->wwwroot/index.html", 'the old top page');

        $result = $this->rebuild();

        $this->assertSame(0, $result->pages_written);
        $this->assertNull($result->top_path);
        $this->assertSame('the old top page', file_get_contents("$this->wwwroot/index.html"));
    }

    public function testTheRealMazesAllGetAPage(): void
    {
        $this->assertSame(152, MazeSeed::load($this->pdo));

        $result = $this->rebuild();

        $this->assertSame(152, $result->pages_written);
        $this->assertSame('/2011/hello-world/', $result->top_path);
        $this->assertStringContainsString('<a href="/2015/bottom-left-middle-right/" rel="prev">', $this->page('/'));
        $this->assertStringContainsString('<a href="/2011/arrow-to-arrow-impossible/" rel="next">', $this->page('/'));
        $this->assertStringContainsString('<h1>七夕 2015</h1>', $this->page('/2015/七夕-2015/'));
        $this->assertFileDoesNotExist("$this->wwwroot/2014/mazes-for-stellar/index.html");
    }
}
