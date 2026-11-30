<?php

declare(strict_types=1);

namespace Maze;

/**
 * Makes the maze pages match the `mazes` table: write every maze's page
 * with its neighbours, remove the pages of mazes that are gone, and put
 * today's maze on the top page.
 *
 * The admin's "Rebuild mazes" button runs it, and so does saving a new
 * maze. It reads nothing but the table.
 */
final readonly class Rebuild
{
    public function __construct(
        private Queue $queue,
        private PageRenderer $renderer,
        private StaticSite $site,
    ) {
    }

    public function run(): RebuildResult
    {
        // Taken before today() below, which may stamp a maze. That only
        // rotates the ring, so every maze's neighbours are the same after it.
        $mazes = $this->queue->inRingOrder();
        $ring = new Ring($mazes);
        foreach ($mazes as $maze) {
            $this->site->writeMaze($maze, $this->renderer->render($maze, $ring->prev($maze), $ring->next($maze)));
        }
        $removed = $this->site->prune($mazes);

        $today = $this->queue->today();
        $top_path = $today !== null && $this->site->writeTop($today) ? $today->path() : null;

        return new RebuildResult(count($mazes), $removed, $top_path);
    }
}
