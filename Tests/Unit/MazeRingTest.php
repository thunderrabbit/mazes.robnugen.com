<?php

declare(strict_types=1);

namespace Tests\Unit;

use Codeception\Test\Unit;
use Maze\Maze;
use Maze\Ring;

class MazeRingTest extends Unit
{
    private static function maze(int $maze_id): Maze
    {
        return new Maze($maze_id, 2011, "m$maze_id", "Maze $maze_id", '', '2011-01-01 00:00:00', null);
    }

    public function testNextAndPrevWrap(): void
    {
        $mazes = [self::maze(5), self::maze(9), self::maze(2)];
        $ring = new Ring($mazes);

        $this->assertSame(9, $ring->next($mazes[0])->maze_id);
        $this->assertSame(2, $ring->next($mazes[1])->maze_id);
        $this->assertSame(5, $ring->next($mazes[2])->maze_id);
        $this->assertSame(2, $ring->prev($mazes[0])->maze_id);
        $this->assertSame(5, $ring->prev($mazes[1])->maze_id);
        $this->assertSame(9, $ring->prev($mazes[2])->maze_id);
    }

    public function testFindsAMazeByItsIdNotTheObject(): void
    {
        $ring = new Ring([self::maze(5), self::maze(9)]);

        $this->assertSame(9, $ring->next(self::maze(5))->maze_id);
    }

    public function testRingOfOne(): void
    {
        $only = self::maze(1);
        $ring = new Ring([$only]);

        $this->assertSame($only, $ring->prev($only));
        $this->assertSame($only, $ring->next($only));
    }

    public function testUnknownMazeThrows(): void
    {
        $ring = new Ring([self::maze(1), self::maze(2)]);

        $this->expectException(\OutOfBoundsException::class);
        $ring->next(self::maze(3));
    }

    public function testEmptyRingKnowsNoMaze(): void
    {
        $this->expectException(\OutOfBoundsException::class);
        (new Ring([]))->prev(self::maze(1));
    }
}
