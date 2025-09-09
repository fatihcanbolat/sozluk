<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Topic.php';

header('Content-Type: application/json');

$query = sanitize($_GET['q'] ?? '');

if (strlen($query) < 2) {
    echo json_encode([]);
    exit;
}

try {
    $topic = new Topic();
    $results = $topic->searchTopics($query, 10);
    
    $suggestions = [];
    foreach ($results as $result) {
        $suggestions[] = [
            'title' => $result['title'],
            'slug' => $result['slug'],
            'entry_count' => $result['entry_count']
        ];
    }
    
    echo json_encode($suggestions);
} catch (Exception $e) {
    echo json_encode([]);
}
?>