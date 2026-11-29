<?php

declare(strict_types=1);

namespace Maze;

/**
 * Prev and next within a list of mazes that joins up at its ends.
 */
final class Ring
{
    /** @var list<Maze> */
    private array $mazes;

    /** @var array<int, int> maze_id => place in the list */
    private array $place = [];

    /**
     * @param list<Maze> $mazes in ring order (Queue::inRingOrder())
     */
    public function __construct(array $mazes)
    {
        $this->mazes = $mazes;
        foreach ($mazes as $index => $maze) {
            $this->place[$maze->maze_id] = $index;
        }
    }

    /**
     * The maze before this one, the last when this is the first. A ring of
     * one maze gives the maze itself.
     */
    public function prev(Maze $maze): Maze
    {
        return $this->step($maze, -1);
    }

    public function next(Maze $maze): Maze
    {
        return $this->step($maze, 1);
    }

    private function step(Maze $maze, int $by): Maze
    {
        $at = $this->place[$maze->maze_id] ?? null;
        if ($at === null) {
            throw new \OutOfBoundsException('That maze is not in the ring.');
        }
        $count = count($this->mazes);
        return $this->mazes[($at + $by + $count) % $count];
    }
}
