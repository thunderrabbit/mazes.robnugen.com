<?php

declare(strict_types=1);

namespace Tests\Unit;

use Codeception\Test\Unit;
use Maze\EBadMazeFile;
use Maze\Importer;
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
     * @param list<string> $slugs a, b and c are from 2011, 2012 and 2015
     */
    private static function file(array $slugs = ['c', 'a', 'b'], string $words = 'words'): string
    {
        $years = ['a' => 2011, 'b' => 2012, 'c' => 2015];
        $mazes = [];
        foreach ($slugs as $slug) {
            $created = $years[$slug] . '-03-29 09:12:15';
            $mazes[] = [
                'year' => $years[$slug],
                'slug' => $slug,
                'title' => "Maze $slug",
                'created' => $created,
                'last_featured' => $created,
                'body_html' => "<p>$words of $slug</p>\n",
            ];
        }
        return json_encode($mazes, JSON_THROW_ON_ERROR);
    }

    private function rebuild(string $json, string $now = '2026-12-01 00:10:00'): RebuildResult
    {
        $config = TestSettings::at(dirname(__DIR__, 2));
        $rebuild = new Rebuild(
            new Importer($this->pdo),
            new Queue($this->pdo, new \DateTimeImmutable($now, new \DateTimeZone('UTC'))),
            new PageRenderer($config, new \Security\CSRFProtectaroo(new \Mlaphp\Request())),
            new StaticSite($this->wwwroot),
        );
        return $rebuild->run($json);
    }

    private function page(string $path): string
    {
        $html = file_get_contents($this->wwwroot . $path . 'index.html');
        $this->assertIsString($html, "no page at $path");
        return $html;
    }

    public function testWritesEveryMazeAndTheTopPage(): void
    {
        $result = $this->rebuild(self::file());

        $this->assertSame(3, $result->import->added);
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
        $this->rebuild(self::file());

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
        $this->rebuild(self::file(), '2026-12-01 00:10:00');
        $pages = TempFolder::tree($this->wwwroot);

        $result = $this->rebuild(self::file(), '2026-12-01 15:00:00');

        $this->assertSame('/2011/a/', $result->top_path);
        $this->assertSame([0, 0, 0], [$result->import->added, $result->import->updated, $result->import->removed]);
        $this->assertSame($pages, TempFolder::tree($this->wwwroot));
    }

    public function testNextDaysRunMovesTheTopPageOn(): void
    {
        $this->rebuild(self::file(), '2026-12-01 00:10:00');

        $result = $this->rebuild(self::file(), '2026-12-02 00:10:00');

        $this->assertSame('/2012/b/', $result->top_path);
        $this->assertSame($this->page('/2012/b/'), $this->page('/'));
        // Its neighbours are as they were: featuring only rotates the ring.
        $this->assertStringContainsString('<a href="/2011/a/" rel="prev">', $this->page('/'));
    }

    public function testChangedWordsReachThePageAndTheTopPage(): void
    {
        $this->rebuild(self::file());

        $result = $this->rebuild(self::file(words: 'new words'), '2026-12-01 09:00:00');

        $this->assertSame(3, $result->import->updated);
        $this->assertStringContainsString('<p>new words of a</p>', $this->page('/'));
        $this->assertStringContainsString('<p>new words of c</p>', $this->page('/2015/c/'));
    }

    public function testRemovedMazeLosesItsPage(): void
    {
        $this->rebuild(self::file());

        $result = $this->rebuild(self::file(['a', 'c']), '2026-12-01 09:00:00');

        $this->assertSame(1, $result->import->removed);
        $this->assertSame(2, $result->pages_written);
        $this->assertSame(['2012/b/index.html'], $result->pages_removed);
        $this->assertSame(['2011', '2015', 'index.html'], TempFolder::names($this->wwwroot));
        $this->assertStringContainsString('<a href="/2015/c/" rel="next">', $this->page('/2011/a/'));
    }

    public function testNoMazesLeavesTheTopPageAlone(): void
    {
        file_put_contents("$this->wwwroot/index.html", 'the old top page');

        $result = $this->rebuild('[]');

        $this->assertSame(0, $result->pages_written);
        $this->assertNull($result->top_path);
        $this->assertSame('the old top page', file_get_contents("$this->wwwroot/index.html"));
    }

    public function testBadFileWritesNothing(): void
    {
        $this->rebuild(self::file());
        $pages = TempFolder::tree($this->wwwroot);
        $rows = MazeTables::rows($this->pdo);

        try {
            $this->rebuild('[{"year": 2011, "slug": "../evil"}]', '2026-12-05 00:00:00');
            $this->fail('The rebuild ran.');
        } catch (EBadMazeFile) {
        }

        $this->assertSame($pages, TempFolder::tree($this->wwwroot));
        $this->assertSame($rows, MazeTables::rows($this->pdo));
    }

    public function testTheRealMazesAllGetAPage(): void
    {
        $json = file_get_contents(dirname(__DIR__, 2) . '/mazes/mazes.json');
        $this->assertIsString($json);

        $result = $this->rebuild($json);

        $this->assertSame(152, $result->pages_written);
        $this->assertSame('/2011/hello-world/', $result->top_path);
        $this->assertStringContainsString('<a href="/2015/bottom-left-middle-right/" rel="prev">', $this->page('/'));
        $this->assertStringContainsString('<a href="/2011/arrow-to-arrow-impossible/" rel="next">', $this->page('/'));
        $this->assertStringContainsString('<h1>七夕 2015</h1>', $this->page('/2015/七夕-2015/'));
        $this->assertFileDoesNotExist("$this->wwwroot/2014/mazes-for-stellar/index.html");
    }
}
