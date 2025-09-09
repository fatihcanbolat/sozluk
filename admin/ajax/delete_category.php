<?php
require_once '../../config/config.php';
require_once '../../classes/Auth.php';
require_once '../../classes/Database.php';

header('Content-Type: application/json');

// Basit admin kontrolü
if (!Auth::isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Giriş yapmanız gerekiyor.']);
    exit;
}

$currentUser = Auth::getCurrentUser();
if (!$currentUser || $currentUser['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Bu işlem için admin yetkisi gerekiyor.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Geçersiz istek metodu.']);
    exit;
}

$categoryId = (int)($_POST['category_id'] ?? 0);

if ($categoryId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Geçersiz kategori ID.']);
    exit;
}

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Kategoriye ait konu var mı kontrol et
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM topics WHERE category_id = ?");
    $stmt->execute([$categoryId]);
    $topicCount = $stmt->fetch()['count'];
    
    if ($topicCount > 0) {
        echo json_encode(['success' => false, 'message' => 'Bu kategoriye ait ' . $topicCount . ' konu bulunuyor. Önce konuları silin.']);
        exit;
    }
    
    $stmt = $db->prepare("DELETE FROM categories WHERE id = ?");
    $stmt->execute([$categoryId]);
    
    if ($stmt->rowCount() > 0) {
        echo json_encode(['success' => true, 'message' => 'Kategori silindi.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Kategori bulunamadı.']);
    }
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Kategori silinirken hata oluştu.']);
}
?>