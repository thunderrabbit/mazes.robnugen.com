<?php

declare(strict_types=1);

namespace Maze;

/**
 * Everything the admin's "Rebuild mazes" button does: make the table match
 * the mazes file, write every maze's page with its neighbours, remove the
 * pages of mazes that are gone, and put today's maze on the top page.
 */
final class Rebuild
{
    public function __construct(
        private readonly Importer $importer,
        private readonly Queue $queue,
        private readonly PageRenderer $renderer,
        private readonly StaticSite $site,
    ) {
    }

    /**
     * @param string $json the contents of mazes/mazes.json
     * @throws EBadMazeFile and then nothing has been written
     */
    public function run(string $json): RebuildResult
    {
        $import = $this->importer->import($json);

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

        return new RebuildResult($import, count($mazes), $removed, $top_path);
    }
}
