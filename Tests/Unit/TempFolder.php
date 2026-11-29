<?php

declare(strict_types=1);

namespace Tests\Unit;

/**
 * Looking into, and clearing away, the temp folders the Maze\ tests write in.
 */
final class TempFolder
{
    /**
     * @return list<string> the names in a folder, sorted
     */
    public static function names(string $folder): array
    {
        $names = scandir($folder);
        return $names === false ? [] : array_values(array_diff($names, ['.', '..']));
    }

    /**
     * Every path under a folder with a file's contents, to compare before and after.
     *
     * @return array<string, string>
     */
    public static function tree(string $folder, string $prefix = ''): array
    {
        $tree = [];
        foreach (self::names($folder) as $name) {
            $path = $folder . '/' . $name;
            if (is_dir($path) && !is_link($path)) {
                $tree[$prefix . $name . '/'] = '';
                $tree += self::tree($path, $prefix . $name . '/');
            } else {
                $tree[$prefix . $name] = is_link($path) ? 'link' : (string) file_get_contents($path);
            }
        }
        return $tree;
    }

    public static function remove(string $folder): void
    {
        foreach (self::names($folder) as $name) {
            $path = $folder . '/' . $name;
            if (is_dir($path) && !is_link($path)) {
                self::remove($path);
            } else {
                unlink($path);
            }
        }
        rmdir($folder);
    }
}
