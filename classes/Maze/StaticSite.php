<?php

declare(strict_types=1);

namespace Maze;

/**
 * The maze pages as files under wwwroot/: each maze at
 * <year>/<slug>/index.html, and the top page, index.html, a copy of one.
 *
 * Every file is written beside its place under another name and then
 * renamed, so a visitor never gets half a page.
 */
final class StaticSite
{
    private const string PAGE = 'index.html';

    public function __construct(private readonly string $wwwroot)
    {
    }

    /**
     * Writes the maze's page to <wwwroot>/<year>/<slug>/index.html.
     */
    public function writeMaze(Maze $maze, string $html): void
    {
        $folder = $this->folderOf($maze);
        if (!is_dir($folder) && !mkdir($folder, recursive: true)) {
            throw new \RuntimeException('Could not make the folder for ' . $maze->path());
        }
        $this->write($folder . '/' . self::PAGE, $html);
    }

    /**
     * Removes the pages of mazes not in $keep, and a year folder left empty.
     *
     * It looks only at folders directly under wwwroot named with exactly
     * four digits, and in those only at folders holding index.html and
     * nothing else: the shape writeMaze() makes. Anything else is left.
     *
     * @param list<Maze> $keep
     * @return list<string> the pages removed, as "2011/hello-world/index.html", sorted
     */
    public function prune(array $keep): array
    {
        $kept = [];
        foreach ($keep as $maze) {
            $kept[] = $maze->year . '/' . $maze->slug;
        }

        $removed = [];
        foreach (self::entries($this->wwwroot) as $year) {
            $year_folder = $this->wwwroot . '/' . $year;
            if (preg_match('/\A[0-9]{4}\z/', $year) !== 1 || !self::isRealDir($year_folder)) {
                continue;
            }
            foreach (self::entries($year_folder) as $slug) {
                $slug_folder = $year_folder . '/' . $slug;
                if (
                    in_array($year . '/' . $slug, $kept, true)
                    || !self::isRealDir($slug_folder)
                    || self::entries($slug_folder) !== [self::PAGE]
                    || !is_file($slug_folder . '/' . self::PAGE)
                ) {
                    continue;
                }
                unlink($slug_folder . '/' . self::PAGE);
                rmdir($slug_folder);
                $removed[] = $year . '/' . $slug . '/' . self::PAGE;
            }
            if (self::entries($year_folder) === []) {
                rmdir($year_folder);
            }
        }
        return $removed;
    }

    /**
     * Makes the top page a copy of that maze's page. False, and the old top
     * page left as it is, if the maze's page has not been written.
     */
    public function writeTop(Maze $maze): bool
    {
        $page = $this->folderOf($maze) . '/' . self::PAGE;
        $html = is_file($page) ? file_get_contents($page) : false;
        if ($html === false) {
            return false;
        }
        $this->write($this->wwwroot . '/' . self::PAGE, $html);
        return true;
    }

    /**
     * A year and a slug become folder names here, so they are checked again
     * however the maze was made: neither may hold a dot or a slash.
     */
    private function folderOf(Maze $maze): string
    {
        $year = (string) $maze->year;
        if (preg_match(Maze::YEAR_PATTERN, $year) !== 1 || preg_match(Maze::SLUG_PATTERN, $maze->slug) !== 1) {
            throw new \InvalidArgumentException('That maze has a year or slug that cannot be a folder name.');
        }
        return $this->wwwroot . '/' . $year . '/' . $maze->slug;
    }

    private function write(string $path, string $contents): void
    {
        // @infection-ignore-all A name nothing else has. No test can tell one from another.
        $temporary = $path . '.' . bin2hex(random_bytes(6)) . '.tmp';
        if (file_put_contents($temporary, $contents) !== strlen($contents) || !rename($temporary, $path)) {
            @unlink($temporary);
            throw new \RuntimeException('Could not write ' . basename(dirname($path)) . '/' . basename($path));
        }
    }

    private static function isRealDir(string $path): bool
    {
        return is_dir($path) && !is_link($path);
    }

    /**
     * @return list<string> the names in a folder, sorted, without . and ..
     */
    private static function entries(string $folder): array
    {
        $names = scandir($folder);
        if ($names === false) {
            return [];
        }
        return array_values(array_diff($names, ['.', '..']));
    }
}
