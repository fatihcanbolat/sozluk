<?php
require_once '../../config/config.php';
require_once '../../classes/Auth.php';
require_once '../../classes/Database.php';

header('Content-Type: application/json');

// Moderatör yetkisi kontrolü
if (!Auth::isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Giriş yapmanız gerekiyor.']);
    exit;
}

$currentUser = Auth::getCurrentUser();
if (!$currentUser || !in_array($currentUser['role'], ['moderator', 'admin'])) {
    echo json_encode(['success' => false, 'message' => 'Bu işlem için moderatör yetkisi gerekiyor.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Geçersiz istek metodu.']);
    exit;
}

$entryId = (int)($_POST['entry_id'] ?? 0);

if ($entryId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Geçersiz entry ID.']);
    exit;
}

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Entry'yi soft delete yap
    $stmt = $db->prepare("UPDATE entries SET is_deleted = 1 WHERE id = ?");
    $stmt->execute([$entryId]);
    
    if ($stmt->rowCount() > 0) {
        // Konunun entry sayısını güncelle
        $stmt = $db->prepare("SELECT topic_id FROM entries WHERE id = ?");
        $stmt->execute([$entryId]);
        $entry = $stmt->fetch();
        
        if ($entry) {
            $topicId = $entry['topic_id'];
            
            // Konunun entry sayısını güncelle
            $stmt = $db->prepare("UPDATE topics SET entry_count = (SELECT COUNT(*) FROM entries WHERE topic_id = ? AND is_deleted = 0) WHERE id = ?");
            $stmt->execute([$topicId, $topicId]);
            
            // Konuda başka entry var mı kontrol et
            $stmt = $db->prepare("SELECT COUNT(*) as entry_count FROM entries WHERE topic_id = ? AND is_deleted = 0");
            $stmt->execute([$topicId]);
            $result = $stmt->fetch();
            
            if ($result['entry_count'] == 0) {
                // Konuda başka entry yoksa konuyu da sil
                $stmt = $db->prepare("UPDATE topics SET is_deleted = 1 WHERE id = ?");
                $stmt->execute([$topicId]);
                echo json_encode(['success' => true, 'message' => 'Entry silindi ve konu da silindi (başka entry yoktu).']);
            } else {
                echo json_encode(['success' => true, 'message' => 'Entry silindi.']);
            }
        } else {
            echo json_encode(['success' => true, 'message' => 'Entry silindi.']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Entry bulunamadı.']);
    }
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Entry silinirken hata oluştu.']);
}
?>