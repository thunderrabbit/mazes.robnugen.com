<?php

declare(strict_types=1);

namespace Tests\Unit;

use Codeception\Test\Unit;

/**
 * wwwroot/.htaccess does for the static maze pages what prepend.php does for
 * the PHP ones. These tests hold the two together, and the redirect list to
 * images/chosen_names.tsv.
 */
class HtaccessTest extends Unit
{
    /** @var list<string> */
    private array $lines;

    protected function _before(): void
    {
        $lines = file(dirname(__DIR__, 2) . '/wwwroot/.htaccess', FILE_IGNORE_NEW_LINES);
        $this->assertIsArray($lines);
        $this->lines = array_map(trim(...), $lines);
    }

    /**
     * The lines inside <FilesMatch "\.html$">.
     *
     * @return list<string>
     */
    private function linesForHtml(): array
    {
        $start = array_search('<FilesMatch "\.html$">', $this->lines, true);
        $end = array_search('</FilesMatch>', $this->lines, true);
        $this->assertIsInt($start);
        $this->assertIsInt($end);
        return array_slice($this->lines, $start + 1, $end - $start - 1);
    }

    /**
     * @return list<array<string, string>> the rows of images/chosen_names.tsv
     */
    private static function images(): array
    {
        $lines = file(dirname(__DIR__, 2) . '/images/chosen_names.tsv', FILE_IGNORE_NEW_LINES);
        $rows = [];
        if ($lines === false) {
            return $rows;
        }
        $header = explode("\t", (string) array_shift($lines));
        foreach ($lines as $line) {
            $cells = explode("\t", $line);
            if (count($cells) === count($header)) {
                $rows[] = array_combine($header, $cells);
            }
        }
        return $rows;
    }

    /**
     * @return array<string, string> old path => where it goes
     */
    private function redirects(): array
    {
        $redirects = [];
        foreach ($this->lines as $line) {
            if (preg_match('/\ARedirect 301 "([^"]+)" "([^"]+)"\z/', $line, $found) === 1) {
                $redirects[$found[1]] = $found[2];
            }
        }
        return $redirects;
    }

    public function testStaticPagesCarryEveryHeaderPhpPagesDo(): void
    {
        $for_html = $this->linesForHtml();

        foreach (\Security\Headers::all() as $name => $value) {
            $this->assertContains('Header always set ' . $name . ' "' . $value . '"', $for_html);
        }
        // And nothing PHP pages do not send, but the one cache line.
        $this->assertCount(count(\Security\Headers::all()) + 1, $for_html);
    }

    public function testStaticPagesAreRevalidated(): void
    {
        $this->assertContains('Header always set Cache-Control "no-cache"', $this->linesForHtml());
    }

    public function testIndexHtmlComesBeforeIndexPhp(): void
    {
        $this->assertContains('DirectoryIndex index.html index.php', $this->lines);
    }

    public function testEveryKeptImageHasARedirect(): void
    {
        $redirects = $this->redirects();
        $kept = 0;
        foreach (self::images() as $image) {
            if ($image['keep'] !== 'yes') {
                continue;
            }
            $kept++;
            $name = $image['chosen_name'];
            $extension = pathinfo($image['wordpress_files'], PATHINFO_EXTENSION);
            $this->assertSame(
                'https://b.robnugen.com/art/mazes/' . substr($name, 0, 4) . '/' . $name . '.' . $extension,
                $redirects['/wp-content/uploads/' . $image['wordpress_files']] ?? null,
                $image['wordpress_files'],
            );
        }
        $this->assertSame(191, $kept);
        $this->assertCount($kept + 3, $redirects);
    }

    public function testTheThreeGoneNamesGoToTheImageRobNamed(): void
    {
        $redirects = $this->redirects();
        $art = 'https://b.robnugen.com/art/mazes/';

        $this->assertSame(
            $art . '2014/2014_aug_5_square_business_card_1.png',
            $redirects['/wp-content/uploads/2014/06/www.mazes.robnugen.com-tighter-curves.png'] ?? null,
        );
        $this->assertSame(
            $art . '2011/2011_aug_16_arrowed_triangles.png',
            $redirects['/wp-content/uploads/2011/08/arrowed_triangles.png'] ?? null,
        );
        $this->assertSame(
            $art . '2011/2011_may_3_duplic8_spirals.jpeg',
            $redirects['/wp-content/uploads/2011/04/duplic8-spirals.jpeg'] ?? null,
        );
    }

    public function testNoRedirectForTheLeftOutImage(): void
    {
        $left_out = array_values(
            array_filter(self::images(), static fn(array $image): bool => $image['keep'] !== 'yes')
        );

        $this->assertCount(1, $left_out);
        $this->assertArrayNotHasKey('/wp-content/uploads/' . $left_out[0]['wordpress_files'], $this->redirects());
    }

    public function testRedirectsSitBetweenTheirMarkers(): void
    {
        $begin = array_search('# BEGIN old uploads', $this->lines, true);
        $end = array_search('# END old uploads', $this->lines, true);
        $this->assertIsInt($begin);
        $this->assertIsInt($end);

        foreach ($this->lines as $number => $line) {
            if (str_starts_with($line, 'Redirect ')) {
                $this->assertTrue($number > $begin && $number < $end, $line);
            }
        }
        $this->assertSame(count($this->redirects()), $end - $begin - 1);
    }
}
