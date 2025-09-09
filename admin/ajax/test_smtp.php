<?php
require_once '../../config/config.php';
require_once '../../classes/Auth.php';
require_once '../../classes/Email.php';

// Basit admin kontrolü
if (!Auth::isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Oturum açmanız gerekiyor.']);
    exit;
}

$currentUser = Auth::getCurrentUser();
if (!$currentUser || $currentUser['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Bu işlem için admin yetkisi gerekiyor.']);
    exit;
}

try {
    $email = new Email();
    $result = $email->testSMTPConnection();
    
    echo json_encode($result);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Test sırasında hata oluştu: ' . $e->getMessage()]);
}
?>
