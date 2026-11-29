<?php

declare(strict_types=1);

namespace Maze;

/**
 * What one import changed in the `mazes` table.
 */
final readonly class ImportResult
{
    public function __construct(
        public int $added,
        public int $updated,
        public int $removed,
    ) {
    }
}
