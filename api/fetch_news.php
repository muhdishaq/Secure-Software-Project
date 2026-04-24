<?php
// api/fetch_news.php
header('Content-Type: application/json');

$jsonPath = 'data.json';

if (!file_exists($jsonPath)) {
    echo json_encode(["error" => "Data file not found"]);
    exit();
}

$rawData = file_get_contents($jsonPath);
$newsItems = json_decode($rawData, true);

// SMART ANALYTICS: Auto-categorize based on content keywords
foreach ($newsItems as &$item) {
    $text = strtolower($item['content']);
    
    // Logic for "Politics" (Westlake City Council story)
    if (strpos($text, 'council') !== false || strpos($text, 'mayor') !== false) {
        $item['inferred_category'] = 'Politic';
    } 
    // Logic for "Sports" (FanDuel/Raiders stories)
    elseif (strpos($text, 'nfl') !== false || strpos($text, 'bet') !== false || strpos($text, 'bowl') !== false) {
        $item['inferred_category'] = 'Sport';
    }
    // Logic for "Health" (CDC/Mosquito stories)
    elseif (strpos($text, 'cdc') !== false || strpos($text, 'virus') !== false || strpos($text, 'health') !== false) {
        $item['inferred_category'] = 'Innovation';
    }
}

echo json_encode($newsItems);