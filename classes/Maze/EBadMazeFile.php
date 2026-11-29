<?php

declare(strict_types=1);

namespace Maze;

/**
 * The mazes file cannot be imported. The message says which maze and why,
 * and is safe to show an admin once escaped.
 */
final class EBadMazeFile extends \RuntimeException
{
}
