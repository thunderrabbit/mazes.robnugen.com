<?php

declare(strict_types=1);

namespace Tests\Unit;

use Codeception\Test\Unit;
use Maze\Maze;
use Maze\StaticSite;

/**
 * In a folder of its own under the system's temp folder, removed afterwards.
 */
class MazeStaticSiteTest extends Unit
{
    private string $root;
    private string $wwwroot;

    protected function _before(): void
    {
        $this->root = sys_get_temp_dir() . '/maze-static-' . bin2hex(random_bytes(6));
        $this->wwwroot = $this->root . '/wwwroot';
        mkdir($this->wwwroot, 0700, true);
    }

    protected function _after(): void
    {
        TempFolder::remove($this->root);
    }

    private static function maze(int $year, string $slug): Maze
    {
        return new Maze(1, $year, $slug, 'A maze', '<p>body</p>', '2011-03-29 09:12:15', null);
    }

    private function put(string $path, string $contents = 'x'): void
    {
        $full = $this->wwwroot . '/' . $path;
        if (!is_dir(dirname($full))) {
            mkdir(dirname($full), 0700, true);
        }
        file_put_contents($full, $contents);
    }

    public function testWritesMazeUnderYearAndSlug(): void
    {
        $site = new StaticSite($this->wwwroot);

        $site->writeMaze(self::maze(2011, 'hello-world'), '<html>hello</html>');
        $site->writeMaze(self::maze(2015, '七夕-2015'), '<html>tanabata</html>');

        $this->assertSame('<html>hello</html>', file_get_contents("$this->wwwroot/2011/hello-world/index.html"));
        $this->assertSame('<html>tanabata</html>', file_get_contents("$this->wwwroot/2015/七夕-2015/index.html"));
        $this->assertSame(['2011', '2015'], TempFolder::names($this->wwwroot));
        $this->assertSame(['index.html'], TempFolder::names("$this->wwwroot/2011/hello-world"), 'no temp file left');
    }

    public function testWritingAgainReplacesThePage(): void
    {
        $site = new StaticSite($this->wwwroot);
        $site->writeMaze(self::maze(2011, 'a'), 'first, and the longer of the two');

        $site->writeMaze(self::maze(2011, 'a'), 'second');

        $this->assertSame('second', file_get_contents("$this->wwwroot/2011/a/index.html"));
        $this->assertSame(['index.html'], TempFolder::names("$this->wwwroot/2011/a"));
    }

    public function testRefusesSlugThatWouldEscape(): void
    {
        $site = new StaticSite($this->wwwroot);
        $bad = [
            self::maze(2011, '../../evil'),
            self::maze(2011, 'a/b'),
            self::maze(2011, '..'),
            self::maze(2011, '.'),
            self::maze(2011, ''),
            self::maze(20111, 'a'),
            self::maze(11, 'a'),
        ];

        foreach ($bad as $maze) {
            try {
                $site->writeMaze($maze, 'evil');
                $this->fail("Wrote $maze->year/$maze->slug");
            } catch (\InvalidArgumentException) {
            }
            try {
                $site->writeTop($maze);
                $this->fail("Read $maze->year/$maze->slug");
            } catch (\InvalidArgumentException) {
            }
        }
        $this->assertSame([], TempFolder::names($this->wwwroot));
        $this->assertSame(['wwwroot'], TempFolder::names($this->root));
    }

    public function testPruneRemovesOnlyMazesNotKept(): void
    {
        $site = new StaticSite($this->wwwroot);
        $site->writeMaze(self::maze(2011, 'a-kept'), 'k');
        $site->writeMaze(self::maze(2011, 'keep'), 'k');
        $site->writeMaze(self::maze(2011, 'gone'), 'g');
        $site->writeMaze(self::maze(2012, 'keep'), 'k');
        $site->writeMaze(self::maze(2012, 'gone-too'), 'g');
        // Sorts before the year folders, and is not one.
        $this->put('1000');

        $removed = $site->prune([self::maze(2011, 'keep'), self::maze(2012, 'keep'), self::maze(2011, 'a-kept')]);

        $this->assertSame(['2011/gone/index.html', '2012/gone-too/index.html'], $removed);
        $this->assertSame(['a-kept', 'keep'], TempFolder::names("$this->wwwroot/2011"));
        $this->assertSame(['keep'], TempFolder::names("$this->wwwroot/2012"));
        $this->assertSame('k', file_get_contents("$this->wwwroot/2011/keep/index.html"));
    }

    public function testKeepingASlugInOneYearDoesNotKeepItInAnother(): void
    {
        $site = new StaticSite($this->wwwroot);
        $site->writeMaze(self::maze(2011, 'a'), 'x');
        $site->writeMaze(self::maze(2012, 'a'), 'x');

        $this->assertSame(['2012/a/index.html'], $site->prune([self::maze(2011, 'a')]));
    }

    public function testPruneLeavesOtherFoldersAlone(): void
    {
        $this->put('css/a.css');
        $this->put('admin/index.php');
        $this->put('admin/mazes/index.php');
        $this->put('login/index.html');
        $this->put('index.html', 'top');
        $this->put('index.php');
        $this->put('2011/keep/index.html');
        $this->put('2011/keep/extra.txt');
        $this->put('2011/other-name/page.html');
        $this->put('2011/a-file');
        $this->put('2011/folder-named-index/index.html/inner.txt');
        $this->put('20111/x/index.html');
        $this->put('201/x/index.html');
        $this->put('abcd/x/index.html');
        $this->put('2013');
        mkdir("$this->wwwroot/2014/empty", 0700, true);
        $before = TempFolder::tree($this->wwwroot);

        $removed = (new StaticSite($this->wwwroot))->prune([]);

        $this->assertSame([], $removed);
        $this->assertSame($before, TempFolder::tree($this->wwwroot));
    }

    public function testPruneDoesNotFollowLinks(): void
    {
        $this->put('../outside/victim/index.html', 'precious');
        symlink("$this->root/outside", "$this->wwwroot/2011");
        mkdir("$this->wwwroot/2012");
        symlink("$this->root/outside/victim", "$this->wwwroot/2012/linked");

        $removed = (new StaticSite($this->wwwroot))->prune([]);

        $this->assertSame([], $removed);
        $this->assertSame('precious', file_get_contents("$this->root/outside/victim/index.html"));
    }

    public function testPruneRemovesEmptyYearFolder(): void
    {
        $site = new StaticSite($this->wwwroot);
        $site->writeMaze(self::maze(2011, 'gone'), 'g');
        $site->writeMaze(self::maze(2012, 'keep'), 'k');
        $site->writeMaze(self::maze(2012, 'gone'), 'g');

        $site->prune([self::maze(2012, 'keep')]);

        $this->assertSame(['2012'], TempFolder::names($this->wwwroot));
    }

    public function testTopIsAByteCopyOfTheMazePage(): void
    {
        $site = new StaticSite($this->wwwroot);
        $html = "<html>\u{4e03}\u{5915} & more\n</html>\n";
        $site->writeMaze(self::maze(2011, 'a'), $html);
        $this->put('index.html', 'the old top page');

        $this->assertTrue($site->writeTop(self::maze(2011, 'a')));

        $this->assertSame($html, file_get_contents("$this->wwwroot/index.html"));
        $this->assertSame(['2011', 'index.html'], TempFolder::names($this->wwwroot), 'no temp file left');
    }

    public function testTopWithoutMazePageReturnsFalseAndLeavesOldTop(): void
    {
        $site = new StaticSite($this->wwwroot);
        $this->put('index.html', 'the old top page');
        mkdir("$this->wwwroot/2011/index-is-a-folder/index.html", 0700, true);

        $this->assertFalse($site->writeTop(self::maze(2011, 'never-written')));
        $this->assertFalse($site->writeTop(self::maze(2011, 'index-is-a-folder')));

        $this->assertSame('the old top page', file_get_contents("$this->wwwroot/index.html"));
    }

    public function testSaysSoWhenTheFolderCannotBeMade(): void
    {
        $this->put('2011', 'a file where the year folder should be');

        try {
            @(new StaticSite($this->wwwroot))->writeMaze(self::maze(2011, 'a'), 'page');
            $this->fail('The write went through.');
        } catch (\RuntimeException $e) {
            $this->assertSame('Could not make the folder for /2011/a/', $e->getMessage());
        }
    }

    public function testAWriteThatFailsSaysSoAndLeavesNoTempFile(): void
    {
        $site = new StaticSite($this->wwwroot);
        // A folder where the page should be: the rename cannot replace it.
        mkdir("$this->wwwroot/2011/a/index.html/inner", 0700, true);

        try {
            @$site->writeMaze(self::maze(2011, 'a'), 'page');
            $this->fail('The write went through.');
        } catch (\RuntimeException $e) {
            $this->assertSame('Could not write a/index.html', $e->getMessage());
        }
        $this->assertSame(['index.html'], TempFolder::names("$this->wwwroot/2011/a"));
    }
}
