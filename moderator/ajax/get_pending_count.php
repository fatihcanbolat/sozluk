<?php
require_once '../../config/config.php';
require_once '../../classes/Auth.php';
require_once '../../classes/User.php';

header('Content-Type: application/json');

// Moderatör yetkisi kontrolü
if (!Auth::isLoggedIn()) {
    echo json_encode(['success' => false, 'count' => 0]);
    exit;
}

$currentUser = Auth::getCurrentUser();
if (!$currentUser || !in_array($currentUser['role'], ['moderator', 'admin'])) {
    echo json_encode(['success' => false, 'count' => 0]);
    exit;
}

try {
    $user = new User();
    $pendingUsers = $user->getPendingUsers();
    $count = count($pendingUsers);
    
    echo json_encode(['success' => true, 'count' => $count]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'count' => 0]);
}
?>