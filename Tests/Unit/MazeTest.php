<?php

declare(strict_types=1);

namespace Tests\Unit;

use Codeception\Test\Unit;
use Maze\Maze;

class MazeTest extends Unit
{
    /**
     * @param array<string, mixed> $changes
     * @return array<string, mixed>
     */
    private static function row(array $changes = []): array
    {
        return array_merge([
            'maze_id' => 7,
            'maze_year' => 2012,
            'slug' => 'trianglish',
            'title' => 'trianglish',
            'body_html' => '<p>Travel from dot to dot.</p>',
            'created_at' => '2012-07-17 00:10:58',
            'last_featured_at' => '2026-12-01 00:10:00',
        ], $changes);
    }

    public function testReadsARow(): void
    {
        $maze = Maze::fromRow(self::row());

        $this->assertSame(7, $maze->maze_id);
        $this->assertSame(2012, $maze->year);
        $this->assertSame('trianglish', $maze->slug);
        $this->assertSame('trianglish', $maze->title);
        $this->assertSame('<p>Travel from dot to dot.</p>', $maze->body_html);
        $this->assertSame('2012-07-17 00:10:58', $maze->created_at);
        $this->assertSame('2026-12-01 00:10:00', $maze->last_featured_at);
    }

    public function testNeverFeaturedIsNull(): void
    {
        $this->assertNull(Maze::fromRow(self::row(['last_featured_at' => null]))->last_featured_at);
    }

    public function testReadsNumbersMySqlGaveAsText(): void
    {
        $maze = Maze::fromRow(self::row(['maze_id' => '7', 'maze_year' => '2012']));

        $this->assertSame([7, 2012], [$maze->maze_id, $maze->year]);
    }

    public function testRefusesARowThatIsNotAMaze(): void
    {
        $bad = [
            ['maze_id' => 'seven'],
            ['maze_id' => null],
            ['maze_year' => 20.12],
            ['slug' => 5],
            ['title' => null],
            ['last_featured_at' => 5],
        ];
        foreach ($bad as $changes) {
            try {
                Maze::fromRow(self::row($changes));
                $this->fail('Read a row with a bad ' . array_key_first($changes));
            } catch (\UnexpectedValueException $e) {
                $this->assertStringContainsString('mazes.' . array_key_first($changes), $e->getMessage());
            }
        }
    }

    public function testPathIsYearThenSlug(): void
    {
        $this->assertSame('/2012/trianglish/', Maze::fromRow(self::row())->path());
    }

    public function testPathEncodesASlugThatIsNotAscii(): void
    {
        $maze = Maze::fromRow(self::row(['maze_year' => 2015, 'slug' => '七夕-2015']));

        $this->assertSame('/2015/%E4%B8%83%E5%A4%95-2015/', $maze->path());
    }

    public function testPatternsRefuseAnythingThatCouldLeaveTheFolder(): void
    {
        foreach (['..', '.', '', 'a/b', '../x', 'a\\b', "a\n", '-a', 'a.b', 'A'] as $slug) {
            $this->assertSame(0, preg_match(Maze::SLUG_PATTERN, $slug), $slug);
        }
        foreach (['a', 'trianglish', '4x4-mullinax', '七夕-2015', str_repeat('a', 190)] as $slug) {
            $this->assertSame(1, preg_match(Maze::SLUG_PATTERN, $slug), $slug);
        }
        foreach (['20111', '201', 'abcd', "2011\n", '1899', '2100', '../1'] as $year) {
            $this->assertSame(0, preg_match(Maze::YEAR_PATTERN, $year), $year);
        }
        $this->assertSame(1, preg_match(Maze::YEAR_PATTERN, '2011'));
    }
}
