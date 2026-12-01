<?php

declare(strict_types=1);

namespace Tests\Unit;

use Codeception\Test\Unit;
use Maze\BodyHtml;
use Maze\MazeImage;

class MazeBodyHtmlTest extends Unit
{
    private const string FULL = 'https://b.robnugen.com/art/mazes/2010/2010_feb_7_simple_labyrinth.jpg';
    private const string W1000 = 'https://b.robnugen.com/art/mazes/2010/2010_feb_7_simple_labyrinth_1000.jpg';

    private static function image(string $caption = ''): MazeImage
    {
        return new MazeImage(self::FULL, self::W1000, 677, 800, $caption);
    }

    public function testParagraphsSplitOnBlankLines(): void
    {
        $this->assertSame("<p>One</p>\n<p>Two</p>\n", BodyHtml::build('T', "One\n\nTwo", []));
    }

    public function testWindowsLineEndsSplitToo(): void
    {
        $this->assertSame("<p>One</p>\n<p>Two</p>\n", BodyHtml::build('T', "One\r\n\r\nTwo\r\n", []));
    }

    public function testOldMacLineEndsSplitToo(): void
    {
        $this->assertSame("<p>One</p>\n<p>Two</p>\n", BodyHtml::build('T', "One\r\rTwo", []));
    }

    public function testALineWithOnlySpacesIsABlankLine(): void
    {
        $this->assertSame("<p>One</p>\n<p>Two</p>\n", BodyHtml::build('T', "One\n \t \nTwo", []));
    }

    public function testSeveralBlankLinesMakeNoEmptyParagraph(): void
    {
        $this->assertSame("<p>One</p>\n<p>Two</p>\n", BodyHtml::build('T', "\n\n  One  \n\n\n\n\nTwo\n\n\n", []));
    }

    public function testASingleLineBreakStaysInsideTheParagraph(): void
    {
        $this->assertSame("<p>a\nb</p>\n", BodyHtml::build('T', "a\r\nb", []));
    }

    public function testTextIsEscaped(): void
    {
        $this->assertSame(
            "<p>5 &lt; 6 &amp; &quot;so&quot; isn&apos;t &lt;b&gt;</p>\n",
            BodyHtml::build('T', '5 < 6 & "so" isn\'t <b>', []),
        );
    }

    public function testFigureMatchesTheShapeTheSeededMazesUse(): void
    {
        $seeded = MazeSeed::row(MazeSeed::statements(MazeSeed::SEED_FILE)[0] ?? '');
        $this->assertNotNull($seeded);
        $figure = '<figure class="maze"><a href="' . self::FULL . '"><img src="' . self::W1000 . '"'
            . ' width="677" height="800" alt="show the ball how to get out!"></a>'
            . '<figcaption>show the ball how to get out!</figcaption></figure>' . "\n";

        $this->assertSame($figure, BodyHtml::build('Hello world!', '', [self::image('show the ball how to get out!')]));
        // The first seeded maze has this figure with other alt text. Everything else is the same.
        $this->assertStringStartsWith(
            str_replace('alt="show the ball how to get out!"', 'alt="Simple Labyrinth"', $figure),
            $seeded['body_html'],
        );
    }

    public function testNoCaptionUsesTheTitleAsAltAndNoFigcaption(): void
    {
        $figure = '<figure class="maze"><a href="' . self::FULL . '"><img src="' . self::W1000 . '"'
            . ' width="677" height="800" alt="Hello world!"></a></figure>' . "\n";

        $this->assertSame($figure, BodyHtml::build('Hello world!', '', [self::image()]));
        $this->assertSame($figure, BodyHtml::build('Hello world!', '', [self::image("  \t ")]));
    }

    public function testCaptionIsTrimmed(): void
    {
        $this->assertStringContainsString(
            'alt="Out!"></a><figcaption>Out!</figcaption>',
            BodyHtml::build('T', '', [self::image("  Out!\n")]),
        );
    }

    public function testCaptionAndTitleAreEscapedInTheFigure(): void
    {
        $this->assertStringContainsString(
            'alt="a &quot;b&quot; &lt;c&gt;"></a><figcaption>a &quot;b&quot; &lt;c&gt;</figcaption>',
            BodyHtml::build('T', '', [self::image('a "b" <c>')]),
        );
        $this->assertStringContainsString(
            'alt="&quot; onload=&quot;x"></a></figure>',
            BodyHtml::build('" onload="x', '', [self::image()]),
        );
    }

    public function testImagesFollowTheParagraphsInOrder(): void
    {
        $second = new MazeImage(
            'https://b.robnugen.com/art/mazes/2026/b.png',
            'https://b.robnugen.com/art/mazes/2026/b_1000.png',
            1000,
            500,
            'second',
        );

        $body = BodyHtml::build('T', "Words\n\nMore", [self::image('first'), $second]);

        $this->assertSame(4, substr_count($body, "\n"));
        $this->assertMatchesRegularExpression(
            '#\A<p>Words</p>\n<p>More</p>\n<figure class="maze">.*first.*</figure>\n'
            . '<figure class="maze"><a href="https://b\.robnugen\.com/art/mazes/2026/b\.png">'
            . '<img src="https://b\.robnugen\.com/art/mazes/2026/b_1000\.png" width="1000" height="500"'
            . ' alt="second"></a><figcaption>second</figcaption></figure>\n\z#',
            $body,
        );
    }

    public function testNothingTypedGivesAnEmptyBody(): void
    {
        $this->assertSame('', BodyHtml::build('T', " \r\n\r\n ", []));
    }
}
