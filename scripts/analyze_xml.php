<?php
// scripts/analyze_xml.php

$xmlFile = __DIR__ . '/../amazeaweek.WordPress.2026-02-10.xml';

if (!file_exists($xmlFile)) {
    die("Error: File not found: $xmlFile\n");
}

$content = file_get_contents($xmlFile);

// Simple regex parser for WP XML export structure
// We just need counts and sample images

// Count items
preg_match_all('#<item>#', $content, $items);
$totalItems = count($items[0]);

// Count published posts
preg_match_all('#<wp:post_type>(?:<!\[CDATA\[)?post(?:\]\]>)?</wp:post_type>.*?<wp:status>(?:<!\[CDATA\[)?publish(?:\]\]>)?</wp:status>#s', $content, $publishedPosts);
$posts = count($publishedPosts[0]);

// Count attachments
preg_match_all('#<wp:post_type>(?:<!\[CDATA\[)?attachment(?:\]\]>)?</wp:post_type>#', $content, $attachments);
$attachmentCount = count($attachments[0]);

// Extract some image URLs
preg_match_all('#<wp:attachment_url>(.*?)</wp:attachment_url>#', $content, $matches);
$imageUrls = $matches[1] ?? [];


echo "Analysis Report:\n";
echo "----------------\n";
echo "Total Items: $totalItems\n";
echo "Estimated Published Posts: $posts\n";
echo "Total Attachments: $attachmentCount\n";
echo "Sample Image URLs:\n";
print_r(array_slice($imageUrls, 0, 5));
