<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Auth.php';
require_once __DIR__ . '/../classes/Entry.php';

header('Content-Type: application/json');

// Giriş kontrolü
if (!Auth::isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Bu işlem için giriş yapmanız gerekiyor.']);
    exit;
}

$currentUser = Auth::getCurrentUser();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $topicId = (int)($_POST['topic_id'] ?? 0);
    $content = trim($_POST['content'] ?? '');
    
    if (!$topicId) {
        echo json_encode(['success' => false, 'message' => 'Geçersiz konu ID.']);
        exit;
    }
    
    if (empty($content)) {
        echo json_encode(['success' => false, 'message' => 'Entry içeriği boş olamaz.']);
        exit;
    }
    
    if (strlen($content) < 10) {
        echo json_encode(['success' => false, 'message' => 'Entry en az 10 karakter olmalıdır.']);
        exit;
    }
    
    if (strlen($content) > 5000) {
        echo json_encode(['success' => false, 'message' => 'Entry en fazla 5000 karakter olabilir.']);
        exit;
    }
    
    try {
        $entry = new Entry();
        $result = $entry->create($topicId, $currentUser['id'], $content);
        
        if ($result['success']) {
            echo json_encode([
                'success' => true, 
                'message' => 'Entry başarıyla eklendi.',
                'redirect' => '?topic=' . $_POST['topic_slug']
            ]);
        } else {
            echo json_encode($result);
        }
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Bir hata oluştu: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Geçersiz istek.']);
}
?>
