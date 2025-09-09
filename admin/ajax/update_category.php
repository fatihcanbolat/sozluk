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
$name = sanitize($_POST['name'] ?? '');
$slug = sanitize($_POST['slug'] ?? '');
$description = sanitize($_POST['description'] ?? '');

if ($categoryId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Geçersiz kategori ID.']);
    exit;
}

if (empty($name) || empty($slug)) {
    echo json_encode(['success' => false, 'message' => 'Kategori adı ve slug gereklidir.']);
    exit;
}

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Slug benzersizlik kontrolü
    $stmt = $db->prepare("SELECT id FROM categories WHERE slug = ? AND id != ?");
    $stmt->execute([$slug, $categoryId]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Bu slug zaten kullanılıyor.']);
        exit;
    }
    
    $stmt = $db->prepare("UPDATE categories SET name = ?, slug = ?, description = ? WHERE id = ?");
    $stmt->execute([$name, $slug, $description, $categoryId]);
    
    if ($stmt->rowCount() > 0) {
        echo json_encode(['success' => true, 'message' => 'Kategori güncellendi.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Kategori bulunamadı.']);
    }
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Kategori güncellenirken hata oluştu.']);
}
?>