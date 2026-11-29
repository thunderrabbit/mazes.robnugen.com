<?php

declare(strict_types=1);

namespace Maze;

/**
 * What one press of "Rebuild mazes" did.
 */
final readonly class RebuildResult
{
    /**
     * @param list<string> $pages_removed as "2011/hello-world/index.html"
     * @param ?string $top_path the address of the maze now on the top page,
     *        or null if the top page was left as it was
     */
    public function __construct(
        public ImportResult $import,
        public int $pages_written,
        public array $pages_removed,
        public ?string $top_path,
    ) {
    }
}
