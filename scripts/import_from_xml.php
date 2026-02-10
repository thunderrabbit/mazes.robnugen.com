<?php
// scripts/import_from_xml.php


class MazeImporter {
    private $xmlContent;

    public function __construct($xmlPath) {
        if (!file_exists($xmlPath)) {
            die("Error: File not found: $xmlPath\n");
        }
        $this->xmlContent = file_get_contents($xmlPath);
    }

    public function run() {
        echo "Starting import...\n";

        $posts = [];
        $attachments = [];

        // 1. Extract all items using explode (faster/safer than regex on large files)
        // XML export has items wrapped in <item>...</item>
        // We can just split by <item>
        $parts = explode('<item>', $this->xmlContent);
        // The first part is the header, remove it
        array_shift($parts);

        $items = [];
        foreach ($parts as $part) {
            // content is up to </item>
            $pos = strpos($part, '</item>');
            if ($pos !== false) {
                $items[] = substr($part, 0, $pos);
            }
        }

        // 2. Separate posts and attachments
        foreach ($items as $itemContent) {
            $postType = $this->getTagValue($itemContent, 'wp:post_type');

            if ($postType === 'post') {
                $posts[] = $itemContent;
            } elseif ($postType === 'attachment') {
                $postId = (int)$this->getTagValue($itemContent, 'wp:post_id');
                $attachments[$postId] = $this->getTagValue($itemContent, 'wp:attachment_url');
            }
        }

        echo "Found " . count($posts) . " posts and " . count($attachments) . " attachments.\n";

        $sqlFile = __DIR__ . '/../mazes_import.sql';
        $handle = fopen($sqlFile, 'w');

        $count = 0;
        foreach ($posts as $itemContent) {
            $count++;
            if ($count % 10 === 0) echo "Processing post $count...\n";

            $sql = $this->importPost($itemContent, $attachments);
            if ($sql) {
                fwrite($handle, $sql . "\n");
            }
        }

        fclose($handle);
        echo "Import complete. Data written to $sqlFile\n";
    }

    private function getTagValue($content, $tagName) {
        // Handle optional CDATA in tag content
        // Pattern: <tagName>(<![CDATA[...]]>|...)</tagName>
        // Also handle tags with attributes like <guid isPermaLink="false">
        // Optimization: prevent catastrophic backtracking
        if (preg_match("#<$tagName(?: [^>]*)?>(.*?)</$tagName>#s", $content, $match)) {
            $value = $match[1];
            // Recursively unwrap CDATA if present
            // e.g. <title><![CDATA[Some Title]]></title>
            if (strpos($value, '<![CDATA[') !== false) {
                 if (preg_match('#^<!\[CDATA\[(.*?)\]\]>$#s', $value, $cdata)) {
                    return $cdata[1];
                }
            }
            return $value;
        }
        return '';
    }

    private function importPost($itemContent, $attachments) {
        $title = $this->getTagValue($itemContent, 'title');
        // Clean title for SQL comment
        $cleanTitle = str_replace(['--', "\n"], ['', ' '], $title);

        $slug = $this->getTagValue($itemContent, 'wp:post_name');
        $date = $this->getTagValue($itemContent, 'wp:post_date');
        $description = $this->getTagValue($itemContent, 'content:encoded');
        $status = $this->getTagValue($itemContent, 'wp:status');

        // Skip if not published
        if ($status !== 'publish') {
            return null;
        }

        // Get Year
        $year = date('Y', strtotime($date));

        // Get Featured Image
        $thumbId = 0;
        // Optimization: Find meta block first
        if (preg_match('#<wp:meta_key>(?:<!\[CDATA\[)?_thumbnail_id(?:\]\]>)?</wp:meta_key>\s*<wp:meta_value>(?:<!\[CDATA\[)?(\d+)(?:\]\]>)?</wp:meta_value>#s', $itemContent, $metaMatch)) {
             $thumbId = (int)$metaMatch[1];
        }

        $imageUrl = null;
        if ($thumbId && isset($attachments[$thumbId])) {
            $imageUrl = $attachments[$thumbId];
        } else {
            // Fallback: simpler regex
            // Find href ending in image extension
            if (preg_match('/href="([^"]+\.(?:jpg|jpeg|png|gif))"/i', $description, $imgMatch)) {
                $imageUrl = $imgMatch[1];
            } elseif (preg_match('/src="([^"]+\.(?:jpg|jpeg|png|gif))"/i', $description, $imgMatch)) {
                 $imageUrl = $imgMatch[1];
            }
        }

        $imagePath = 'NULL';
        if ($imageUrl) {
            $ext = pathinfo(parse_url($imageUrl, PHP_URL_PATH), PATHINFO_EXTENSION);
            if (!$ext) $ext = 'jpg';

            // Generate remote path: https://b.robnugen.com/art/mazes/YYYY/slug.ext
            // BUT for the database, we likely just want the relative part if the root is in Config
            // or the full URL?
            // The schema says `image_path` VARCHAR(255).
            // The previous code was storing relative path like "2015/slug.jpg"
            // And Config has `maze_url_root`.
            // So we should verify if we store relative or full.
            // The user said: "image_path is good because we will NOT serve the images from this site... So the above URL root needs to be in config.php"
            // This implies the DB should store the relative path, and the template/config handles the domain.

            // Construct filename relative to maze root
            // Clean filename
            $filename = "{$slug}.{$ext}";

            // Map renamed files
            if ($slug === '%e4%b8%83%e5%a4%95-2015') {
                $filename = 'tanabata.png';
            }

            $relativePath = $filename;
            $imagePath = $this->quote($relativePath);
        }

        // Generate SQL
        $sql = sprintf(
            "INSERT INTO mazes (title, slug, maze_year, published_at, description, image_path) VALUES (%s, %s, %d, %s, %s, %s);",
            $this->quote($title),
            $this->quote($slug),
            $year,
            $this->quote($date),
            $this->quote($description),
            $imagePath
        );

        return "-- $cleanTitle\n" . $sql;
    }

    private function quote($str) {
        if ($str === null) return 'NULL';
        // Basic escaping for SQL file generation (PDO quote not available without connection)
        // This is a minimal implementation.
        return "'" . addslashes($str) . "'";
    }
}

$xmlFile = __DIR__ . '/../amazeaweek.WordPress.2026-02-10.xml';
$importer = new MazeImporter($xmlFile);
$importer->run();
