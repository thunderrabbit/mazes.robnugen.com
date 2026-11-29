<?php

declare(strict_types=1);

namespace Tests\Unit;

use Codeception\Test\Unit;
use Maze\Maze;
use Maze\PageRenderer;

/**
 * Renders through the real templates in templates/.
 */
class MazePageRendererTest extends Unit
{
    private const string BODY = "<p>Travel from dot to dot; mind the &amp;.</p>\n"
        . '<figure class="maze"><a href="https://b.robnugen.com/art/mazes/2010/x.jpg">'
        . '<img src="https://b.robnugen.com/art/mazes/2010/x_1000.jpg" width="677" height="800" alt="x"></a>'
        . "<figcaption>show the ball how to get out!</figcaption></figure>\n";

    protected function _before(): void
    {
        $_SESSION = [\Security\CSRFProtectaroo::FIELD => 'token-for-template-tests'];
    }

    protected function _after(): void
    {
        unset($_SESSION);
    }

    private static function maze(int $maze_id, int $year, string $slug, string $title = 'A maze'): Maze
    {
        return new Maze($maze_id, $year, $slug, $title, self::BODY, "$year-03-29 09:12:15", null);
    }

    private function render(?Maze $maze = null, string $site_title = "Barefoot Rob's Maze Site"): string
    {
        $config = new \Config\Settings(
            app_path: dirname(__DIR__, 2),
            dbHost: 'localhost',
            dbName: 'test',
            dbUser: 'test',
            dbPass: 'test',
            domain_name: 'example.com',
            cookie_name: 'test_auth',
            site_title: $site_title,
        );
        $renderer = new PageRenderer($config, new \Security\CSRFProtectaroo(new \Mlaphp\Request()));

        return $renderer->render(
            $maze ?? self::maze(1, 2011, 'a', 'Hello world!'),
            self::maze(3, 2015, 'c'),
            self::maze(2, 2012, 'b'),
        );
    }

    public function testShowsTitleDateBodyAndRingLinks(): void
    {
        $html = $this->render();

        $this->assertStringStartsWith('<!doctype html>', $html);
        $this->assertStringContainsString('<h1>Hello world!</h1>', $html);
        $this->assertStringContainsString('<time datetime="2011-03-29">29 March 2011</time>', $html);
        $this->assertStringContainsString('<a href="/2015/c/" rel="prev">', $html);
        $this->assertStringContainsString('<a href="/2012/b/" rel="next">', $html);
        $this->assertStringContainsString('</html>', $html);
    }

    public function testOrderIsHeaderTitleBodyThenRing(): void
    {
        $html = $this->render();

        $header = strpos($html, '<header class="site">');
        $title = strpos($html, '<h1>');
        $body = strpos($html, '<figure class="maze">');
        $ring = strpos($html, '<nav class="ring"');
        $this->assertIsInt($header);
        $this->assertIsInt($ring);
        $this->assertTrue($header < $title && $title < $body && $body < $ring);
    }

    public function testDateHasNoLeadingZero(): void
    {
        $maze = new Maze(1, 2012, 'a', 'A', self::BODY, '2012-07-05 23:59:59', null);

        $this->assertStringContainsString('<time datetime="2012-07-05">5 July 2012</time>', $this->render($maze));
    }

    public function testTitleIsEscapedOnce(): void
    {
        $html = $this->render(self::maze(1, 2011, 'a', 'Cats & <dogs> "now"'));

        $this->assertStringContainsString('<h1>Cats &amp; &lt;dogs&gt; &quot;now&quot;</h1>', $html);
        $this->assertStringContainsString(
            "<title>Cats &amp; &lt;dogs&gt; &quot;now&quot; | Barefoot Rob&#039;s Maze Site</title>",
            $html,
        );
        $this->assertStringNotContainsString('&amp;amp;', $html);
        $this->assertStringNotContainsString('<dogs>', $html);
    }

    public function testBodyHtmlIsNotEscaped(): void
    {
        $html = $this->render();

        $this->assertStringContainsString(self::BODY, $html);
        $this->assertStringNotContainsString('&lt;figure', $html);
    }

    public function testMenuIsOnlyProfile(): void
    {
        $html = $this->render();

        $this->assertStringContainsString('<nav><a href="/profile/">Profile</a></nav>', $html);
        foreach (['Log in', 'Logout', '/admin/', 'csrf', 'token-for-template-tests', 'NavBar'] as $absent) {
            $this->assertStringNotContainsString($absent, $html);
        }
    }

    public function testUsesTheSiteTitle(): void
    {
        $html = $this->render(site_title: 'Mazes & <more>');

        $this->assertStringContainsString('<a class="name" href="/">Mazes &amp; &lt;more&gt;</a>', $html);
        $this->assertStringContainsString('<title>Hello world! | Mazes &amp; &lt;more&gt;</title>', $html);
    }

    public function testLinksTheVersionedStylesheet(): void
    {
        $html = $this->render();

        $this->assertStringContainsString(
            '<link rel="stylesheet" href="/css/' . \Version\Site::SEMVER . '/maze.css">',
            $html,
        );
        $this->assertStringNotContainsString('<style', $html);
        $this->assertStringNotContainsString('<script', $html);
    }

    public function testRingLinksEncodeASlugThatIsNotAscii(): void
    {
        $config = TestSettings::at(dirname(__DIR__, 2));
        $renderer = new PageRenderer($config, new \Security\CSRFProtectaroo(new \Mlaphp\Request()));

        $html = $renderer->render(self::maze(1, 2011, 'a'), self::maze(2, 2015, '七夕-2015'), self::maze(3, 2012, 'b'));

        $this->assertStringContainsString('<a href="/2015/%E4%B8%83%E5%A4%95-2015/" rel="prev">', $html);
    }

    public function testTheStylesheetHidesEverythingButTheMazeOnPaper(): void
    {
        $css = file_get_contents(dirname(__DIR__, 2) . '/wwwroot/css/maze.css');
        $this->assertIsString($css);
        $print = strstr($css, '@media print');
        $this->assertIsString($print);

        foreach (['header.site', '.maze-head', '.text p', 'figcaption', 'nav.ring', 'details > summary'] as $hidden) {
            $this->assertStringContainsString($hidden, $print);
        }
        $this->assertStringContainsString('max-height: 270mm', $print);
        $this->assertStringContainsString('break-after: page', $print);
    }
}
