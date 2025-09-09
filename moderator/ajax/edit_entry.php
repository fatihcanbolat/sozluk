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
$content = trim($_POST['content'] ?? '');

if ($entryId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Geçersiz entry ID.']);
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
    echo json_encode(['success' => false, 'message' => 'Entry çok uzun.']);
    exit;
}

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Eski içeriği al (geçmiş için)
    $stmt = $db->prepare("SELECT content FROM entries WHERE id = ?");
    $stmt->execute([$entryId]);
    $oldEntry = $stmt->fetch();
    
    if (!$oldEntry) {
        echo json_encode(['success' => false, 'message' => 'Entry bulunamadı.']);
        exit;
    }
    
    // Entry'yi güncelle
    $stmt = $db->prepare("UPDATE entries SET content = ?, updated_at = NOW() WHERE id = ?");
    $stmt->execute([$content, $entryId]);
    
    if ($stmt->rowCount() > 0) {
        // Düzenleme geçmişini kaydet
        $stmt = $db->prepare("INSERT INTO entry_edits (entry_id, edited_by, old_content, new_content, edit_reason) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$entryId, $currentUser['id'], $oldEntry['content'], $content, 'Moderatör tarafından düzenlendi']);
        
        echo json_encode(['success' => true, 'message' => 'Entry güncellendi.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Entry güncellenemedi.']);
    }
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Entry güncellenirken hata oluştu.']);
}
?>