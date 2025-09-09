<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Auth.php';
require_once __DIR__ . '/../classes/Topic.php';
require_once __DIR__ . '/../classes/Entry.php';

header('Content-Type: application/json');

// Sadece POST isteklerini kabul et
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Geçersiz istek metodu.']);
    exit;
}

// Giriş ve yetki kontrolü
if (!Auth::canCreateTopic()) {
    if (!Auth::isLoggedIn()) {
        echo json_encode(['success' => false, 'message' => 'Bu işlem için giriş yapmanız gerekiyor.']);
    } elseif (!Auth::isApproved()) {
        echo json_encode(['success' => false, 'message' => 'Hesabınız henüz onaylanmamış.']);
    }
    exit;
}

$title = sanitize($_POST['title'] ?? '');
$categoryId = (int)($_POST['category_id'] ?? 0);
$content = trim($_POST['content'] ?? '');

// Validasyon
if (empty($title)) {
    echo json_encode(['success' => false, 'message' => 'Konu başlığı boş olamaz.']);
    exit;
}

if ($categoryId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Geçerli bir kategori seçin.']);
    exit;
}

if (empty($content)) {
    echo json_encode(['success' => false, 'message' => 'İlk entry boş olamaz.']);
    exit;
}

if (strlen($title) < 3) {
    echo json_encode(['success' => false, 'message' => 'Konu başlığı en az 3 karakter olmalıdır.']);
    exit;
}

if (strlen($title) > 255) {
    echo json_encode(['success' => false, 'message' => 'Konu başlığı çok uzun.']);
    exit;
}

if (strlen($content) < 10) {
    echo json_encode(['success' => false, 'message' => 'İlk entry en az 10 karakter olmalıdır.']);
    exit;
}

if (strlen($content) > 5000) {
    echo json_encode(['success' => false, 'message' => 'İlk entry çok uzun.']);
    exit;
}

try {
    $topic = new Topic();
    $entry = new Entry();
    
    // Önce konuyu oluştur
    $result = $topic->create($title, $categoryId, $_SESSION['user_id']);
    
    if ($result['success']) {
        $topicId = $result['id'];
        
        // İlk entry'yi oluştur
        $entryResult = $entry->create($topicId, $_SESSION['user_id'], $content);
        
        if ($entryResult['success']) {
            echo json_encode([
                'success' => true, 
                'message' => 'Konu ve ilk entry başarıyla oluşturuldu.',
                'redirect' => '?topic=' . $result['slug']
            ]);
        } else {
            // Entry oluşturulamadıysa konuyu sil
            $topic->delete($topicId);
            echo json_encode([
                'success' => false, 
                'message' => 'Konu oluşturuldu ama ilk entry eklenemedi. Lütfen tekrar deneyin.'
            ]);
        }
    } else {
        // Duplicate konu kontrolü
        if (isset($result['duplicate']) && $result['duplicate']) {
            $existingTopic = $topic->getTopicByTitle($title);
            if ($existingTopic) {
                echo json_encode([
                    'success' => false, 
                    'message' => 'Bu konu adı zaten mevcut.',
                    'duplicate' => true,
                    'existing_topic' => [
                        'id' => $existingTopic['id'],
                        'title' => $existingTopic['title'],
                        'slug' => $existingTopic['slug'],
                        'category_name' => $existingTopic['category_name'],
                        'created_by_username' => $existingTopic['created_by_username']
                    ]
                ]);
            } else {
                echo json_encode($result);
            }
        } else {
            echo json_encode($result);
        }
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Bir hata oluştu: ' . $e->getMessage()]);
}
?>