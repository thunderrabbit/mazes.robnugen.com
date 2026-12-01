<?php

declare(strict_types=1);

namespace Tests\Unit;

use Codeception\Test\Unit;
use Maze\Maze;
use Maze\NewMazeForm;
use Maze\RebuildResult;

/**
 * The admin's two maze templates: whatever was typed is escaped, and the
 * new-maze form shows again exactly what Save was given.
 */
class MazeAdminTemplatesTest extends Unit
{
    private const string FULL = 'https://b.robnugen.com/art/mazes/2026/2026_nov_30_new_one.jpeg';
    private const string W1000 = 'https://b.robnugen.com/art/mazes/2026/2026_nov_30_new_one_1000.jpeg';

    protected function _after(): void
    {
        unset($_SESSION);
    }

    /**
     * @param array<string, mixed> $vars
     */
    private function render(string $template, array $vars): string
    {
        // $_SESSION is just an array until session_start(), so this stays session-free.
        $_SESSION = [\Security\CSRFProtectaroo::FIELD => 'page-token'];
        $page = new \View\Template(
            config: TestSettings::at(dirname(__DIR__, 2)),
            csrf: new \Security\CSRFProtectaroo(new \Mlaphp\Request()),
            admin_count: 0,
        );
        $page->setTemplate($template);
        foreach ($vars as $name => $value) {
            $page->set($name, $value);
        }
        return $page->grabTheGoods();
    }

    private function formPage(NewMazeForm $form, bool $fresh = false): string
    {
        return $this->render('admin/maze_new.tpl.php', ['form' => $form, 'fresh' => $fresh]);
    }

    private static function typed(): NewMazeForm
    {
        return NewMazeForm::fromPost([
            'title' => 'A "b" <c>',
            'slug' => 'Bad <Slug>',
            'date' => 'soon"',
            'image_name' => 'new_one',
            'description' => "One </textarea><script>\r\n\r\nTwo",
            'image_full' => [self::FULL],
            'image_w1000' => [self::W1000],
            'image_width' => ['1000'],
            'image_height' => ['750'],
            'image_caption' => ['Out "here" <b>'],
        ]);
    }

    public function testBlankFormHasEveryFieldTheScriptAndSaveNeed(): void
    {
        $html = $this->formPage(NewMazeForm::blank('2026-11-30'), fresh: true);

        $this->assertStringContainsString('<form id="maze-form" action="/admin/mazes/new.php" method="POST">', $html);
        $this->assertStringContainsString('name="csrf_token" value="page-token"', $html);
        foreach (['maze-title' => 'title', 'maze-slug' => 'slug', 'maze-image-name' => 'image_name'] as $id => $name) {
            $this->assertMatchesRegularExpression(
                '/<input type="text" id="' . $id . '" name="' . $name . '"[^>]* value="">/',
                $html,
            );
        }
        $this->assertMatchesRegularExpression(
            '/<input type="date" id="maze-date" name="date"[^>]* value="2026-11-30" data-fresh="1">/',
            $html,
        );
        $this->assertStringContainsString('<textarea id="maze-description" name="description"', $html);
        $this->assertStringContainsString('<button type="button" id="maze-upload">', $html);
        $this->assertStringContainsString('<p id="maze-upload-note" role="status"></p>', $html);
        $this->assertStringContainsString('<ul id="maze-images"></ul>', $html);
        $this->assertStringContainsString(
            '<script src="/js/' . \Version\Site::SEMVER . '/maze-form.js" defer></script>',
            $html,
        );
        $this->assertStringNotContainsString('Nothing was saved', $html);
    }

    public function testWhatWasTypedComesBackEscaped(): void
    {
        $html = $this->formPage(self::typed());

        $this->assertStringContainsString('value="A &quot;b&quot; &lt;c&gt;"', $html);
        $this->assertStringContainsString('value="Bad &lt;Slug&gt;"', $html);
        $this->assertStringContainsString('value="soon&quot;"', $html);
        $this->assertStringNotContainsString('data-fresh', $html);
        $this->assertStringContainsString(">One &lt;/textarea&gt;&lt;script&gt;\r\n\r\nTwo</textarea>", $html);
        $this->assertStringNotContainsString('<script>', $html);
    }

    public function testProblemsAreListed(): void
    {
        $html = $this->formPage(self::typed()->withProblem('A maze is already at /2026/<x>/.'));

        $this->assertStringContainsString('<strong>Nothing was saved.</strong>', $html);
        $this->assertStringContainsString('<li>The slug must be lower-case letters, digits and hyphens.</li>', $html);
        $this->assertStringContainsString('<li>The date must be a real date, as YYYY-MM-DD.</li>', $html);
        $this->assertStringContainsString('<li>A maze is already at /2026/&lt;x&gt;/.</li>', $html);
    }

    public function testAnImageComesBackAsARowThatPostsTheSameFields(): void
    {
        $html = $this->formPage(self::typed());

        $row = '<li class="maze-image">'
            . '<img src="' . self::W1000 . '" width="120" alt="">'
            . '<input type="hidden" name="image_full[]" value="' . self::FULL . '">'
            . '<input type="hidden" name="image_w1000[]" value="' . self::W1000 . '">'
            . '<input type="hidden" name="image_width[]" value="1000">'
            . '<input type="hidden" name="image_height[]" value="750">'
            . '<label>Caption <input type="text" name="image_caption[]" value="Out &quot;here&quot; &lt;b&gt;"></label>'
            . '<button type="button" class="maze-image-remove">Remove</button>'
            . '</li>';
        $this->assertStringContainsString($row, preg_replace('/>\s+</', '><', $html) ?? '');
    }

    /**
     * @param array<string, mixed> $vars
     */
    private function adminPage(array $vars = []): string
    {
        return $this->render('admin/mazes.tpl.php', $vars + [
            'mazes' => [],
            'featured_today' => null,
            'result' => null,
            'added' => null,
            'pages_failed' => false,
        ]);
    }

    public function testAdminPageLinksTheNewMazeForm(): void
    {
        $html = $this->adminPage();

        $this->assertStringContainsString('<a href="/admin/mazes/new.php">New maze</a>', $html);
        $this->assertStringContainsString('0 mazes in the table.', $html);
        $this->assertStringNotContainsString('Added', $html);
        $this->assertStringNotContainsString('Rebuilt', $html);
    }

    public function testAdminPageListsTheMazesInTheOrderGiven(): void
    {
        $html = $this->adminPage(['mazes' => [
            new Maze(153, 2026, 'new-one', 'New <one>', '', '2026-11-30 00:00:00', null),
            new Maze(1, 2011, 'hello-world', 'Hello world!', '', '2011-03-29 09:12:15', '2026-11-29 00:07:01'),
            new Maze(150, 2015, '七夕-2015', '七夕 2015', '', '2015-07-07 10:00:00', null),
        ]]);

        $this->assertStringContainsString('3 mazes in the table.', $html);
        $this->assertMatchesRegularExpression(
            '#<td>2026-11-30</td>\s*<td><a href="/2026/new-one/">New &lt;one&gt;</a></td>.*'
            . '<td>2011-03-29</td>\s*<td><a href="/2011/hello-world/">Hello world!</a></td>.*'
            . '<td>2015-07-07</td>\s*<td><a href="/2015/%E4%B8%83%E5%A4%95-2015/">七夕 2015</a></td>#s',
            $html,
        );
    }

    public function testAdminPageNamesTheMazeJustAdded(): void
    {
        $added = new Maze(153, 2026, 'new-one', 'New <one>', '', '2026-11-30 00:00:00', null);

        $html = $this->adminPage(['added' => $added]);

        $this->assertStringContainsString(
            '<strong>Added</strong> <a href="/2026/new-one/">New &lt;one&gt;</a>.',
            $html,
        );
    }

    public function testAdminPageSaysWhenAnAddedMazeHasNoPageYet(): void
    {
        $added = new Maze(153, 2026, 'new-one', 'New one', '', '2026-11-30 00:00:00', null);

        $html = $this->adminPage(['added' => $added, 'pages_failed' => true]);

        $this->assertStringContainsString(
            '<strong>Saved</strong> New one, but the maze pages could not be written.'
            . ' Press Rebuild mazes to try again.',
            $html,
        );
        $this->assertStringNotContainsString('<a href="/2026/new-one/">', $html);
        $this->assertStringNotContainsString('<strong>Added</strong>', $html);
    }

    public function testAdminPageSaysWhatARebuildDid(): void
    {
        $html = $this->adminPage(['result' => new RebuildResult(153, ['2012/b/index.html'], null)]);

        $this->assertMatchesRegularExpression(
            '#<strong>Rebuilt\.</strong>\s+153 pages written,\s+1 pages removed\.\s+The top page was left as it was\.#',
            $html,
        );
    }
}
