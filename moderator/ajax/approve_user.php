<?php
require_once '../../config/config.php';
require_once '../../classes/Auth.php';
require_once '../../classes/User.php';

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

$userId = (int)($_POST['user_id'] ?? 0);

if ($userId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Geçersiz kullanıcı ID.']);
    exit;
}

try {
    $user = new User();
    $result = $user->approveUser($userId);
    echo json_encode($result);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Bir hata oluştu: ' . $e->getMessage()]);
}
?>