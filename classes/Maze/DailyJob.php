<?php

declare(strict_types=1);

namespace Maze;

/**
 * What the hourly cron job does: make the top page today's maze.
 *
 * It runs every hour and changes something once a UTC day. DreamHost's cron
 * keeps US Pacific time with daylight saving, so no single hour is always
 * just after midnight UTC.
 */
final class DailyJob
{
    public function __construct(private readonly Queue $queue, private readonly StaticSite $site)
    {
    }

    /**
     * @return string one line for the cron log
     */
    public function run(): string
    {
        $maze = $this->queue->today();
        if ($maze === null) {
            return 'no mazes';
        }
        if (!$this->site->writeTop($maze)) {
            // The queue has moved on, and stays on this maze all day. The
            // next rebuild writes its page and the top page with it.
            return 'page for ' . $maze->path() . ' is missing: rebuild mazes';
        }
        return 'top page is ' . $maze->path();
    }
}
