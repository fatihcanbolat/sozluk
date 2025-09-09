<?php
require_once 'config/config.php';
require_once 'classes/Auth.php';
require_once 'classes/User.php';

// Giriş kontrolü
Auth::requireLogin();

$user = new User();
$currentUser = Auth::getCurrentUser();
$userData = $user->getUserById($currentUser['id']);

$message = '';
$error = '';

// Profil güncelleme
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'update_profile') {
        $bio = sanitize($_POST['bio'] ?? '');
        $profileImage = sanitize($_POST['profile_image'] ?? '');
        
        $updateData = [];
        if (!empty($bio)) $updateData['bio'] = $bio;
        if (!empty($profileImage)) $updateData['profile_image'] = $profileImage;
        
        if (!empty($updateData)) {
            $result = $user->updateProfile($currentUser['id'], $updateData);
            if ($result['success']) {
                $message = $result['message'];
                $userData = $user->getUserById($currentUser['id']); // Güncel veriyi al
            } else {
                $error = $result['message'];
            }
        }
    }
    
    if ($_POST['action'] === 'change_password') {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        
        if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
            $error = 'Tüm şifre alanları gereklidir.';
        } elseif ($newPassword !== $confirmPassword) {
            $error = 'Yeni şifreler eşleşmiyor.';
        } elseif (strlen($newPassword) < 6) {
            $error = 'Yeni şifre en az 6 karakter olmalıdır.';
        } else {
            $result = $user->changePassword($currentUser['id'], $currentPassword, $newPassword);
            if ($result['success']) {
                $message = $result['message'];
            } else {
                $error = $result['message'];
            }
        }
    }
}

// Kullanıcının entrylerini al
try {
    $database = new Database();
    $db = $database->getConnection();
    
    $stmt = $db->prepare("SELECT e.*, t.title as topic_title, t.slug as topic_slug 
                         FROM entries e 
                         LEFT JOIN topics t ON e.topic_id = t.id 
                         WHERE e.user_id = ? AND e.is_deleted = 0 
                         ORDER BY e.created_at DESC 
                         LIMIT 10");
    $stmt->execute([$currentUser['id']]);
    $userEntries = $stmt->fetchAll();
    
} catch(PDOException $e) {
    $userEntries = [];
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hesabım - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/profile.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="container">
            <div class="header-content">
                <div class="logo">
                    <h1><a href="index.php"><?php echo SITE_NAME; ?></a></h1>
                </div>
                
                <!-- Arama Kutusu -->
                <div class="search-box">
                    <form method="GET" action="search.php">
                        <input type="text" name="q" placeholder="Konu ara...">
                        <button type="submit"><i class="fas fa-search"></i></button>
                    </form>
                </div>
                
                <!-- Kullanıcı Menüsü -->
                <div class="user-menu">
                    <div class="user-info">
                        <span>Hoş geldin, <strong><?php echo $_SESSION['username']; ?></strong></span>
                        <a href="logout.php" class="btn btn-outline">Çıkış</a>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Ana İçerik -->
    <main class="main-content">
        <div class="container">
            <div class="profile-layout">
                <!-- Sol Panel - Profil Bilgileri -->
                <aside class="profile-sidebar">
                    <div class="profile-card">
                        <div class="profile-avatar">
                            <?php if ($userData['profile_image']): ?>
                                <img src="<?php echo htmlspecialchars($userData['profile_image']); ?>" alt="Profil Resmi">
                            <?php else: ?>
                                <i class="fas fa-user"></i>
                            <?php endif; ?>
                        </div>
                        
                        <div class="profile-info">
                            <h2><?php echo htmlspecialchars($userData['username']); ?></h2>
                            <p class="profile-email"><?php echo htmlspecialchars($userData['email']); ?></p>
                            
                            <div class="profile-stats">
                                <div class="stat">
                                    <span class="stat-number"><?php echo count($userEntries); ?></span>
                                    <span class="stat-label">Entry</span>
                                </div>
                                <div class="stat">
                                    <span class="stat-number">0</span>
                                    <span class="stat-label">Konu</span>
                                </div>
                            </div>
                            
                            <div class="profile-status">
                                <span class="role-badge role-<?php echo $userData['role']; ?>">
                                    <?php echo ucfirst($userData['role']); ?>
                                </span>
                                <?php if ($userData['is_approved']): ?>
                                    <span class="status-badge approved">Onaylı</span>
                                <?php else: ?>
                                    <span class="status-badge pending">Bekliyor</span>
                                <?php endif; ?>
                                <?php if ($userData['email_verified']): ?>
                                    <span class="status-badge verified">Email Doğrulu</span>
                                <?php else: ?>
                                    <span class="status-badge unverified">Email Doğrulanmamış</span>
                                <?php endif; ?>
                            </div>
                            
                            <div class="profile-actions">
                                <?php if ($userData['role'] === 'admin'): ?>
                                    <a href="admin/index.php" class="btn btn-primary btn-sm">
                                        <i class="fas fa-cog"></i> Admin Panel
                                    </a>
                                <?php elseif ($userData['role'] === 'moderator'): ?>
                                    <a href="moderator/index.php" class="btn btn-primary btn-sm">
                                        <i class="fas fa-shield-alt"></i> Moderatör Panel
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </aside>

                <!-- Sağ Panel - İçerik -->
                <section class="profile-content">
                    <!-- Mesajlar -->
                    <?php if ($message): ?>
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle"></i>
                            <?php echo $message; ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-error">
                            <i class="fas fa-exclamation-circle"></i>
                            <?php echo $error; ?>
                        </div>
                    <?php endif; ?>

                    <!-- Profil Düzenleme -->
                    <div class="profile-section">
                        <div class="section-header">
                            <h3><i class="fas fa-user-edit"></i> Profil Düzenle</h3>
                        </div>
                        
                        <form method="POST" class="profile-form">
                            <input type="hidden" name="action" value="update_profile">
                            
                            <div class="form-group">
                                <label for="profile_image">Profil Resmi URL:</label>
                                <input type="url" id="profile_image" name="profile_image" 
                                       value="<?php echo htmlspecialchars($userData['profile_image'] ?? ''); ?>"
                                       placeholder="https://example.com/image.jpg">
                            </div>
                            
                            <div class="form-group">
                                <label for="bio">Hakkımda:</label>
                                <textarea id="bio" name="bio" rows="4" 
                                          placeholder="Kendiniz hakkında kısa bir açıklama yazın..."><?php echo htmlspecialchars($userData['bio'] ?? ''); ?></textarea>
                            </div>
                            
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Profili Güncelle
                            </button>
                        </form>
                    </div>

                    <!-- Şifre Değiştirme -->
                    <div class="profile-section">
                        <div class="section-header">
                            <h3><i class="fas fa-lock"></i> Şifre Değiştir</h3>
                        </div>
                        
                        <form method="POST" class="profile-form">
                            <input type="hidden" name="action" value="change_password">
                            
                            <div class="form-group">
                                <label for="current_password">Mevcut Şifre:</label>
                                <input type="password" id="current_password" name="current_password" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="new_password">Yeni Şifre:</label>
                                <input type="password" id="new_password" name="new_password" required minlength="6">
                            </div>
                            
                            <div class="form-group">
                                <label for="confirm_password">Yeni Şifre Tekrar:</label>
                                <input type="password" id="confirm_password" name="confirm_password" required minlength="6">
                            </div>
                            
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-key"></i> Şifreyi Değiştir
                            </button>
                        </form>
                    </div>

                    <!-- Son Entrylerim -->
                    <div class="profile-section">
                        <div class="section-header">
                            <h3><i class="fas fa-comments"></i> Son Entrylerim</h3>
                        </div>
                        
                        <div class="user-entries">
                            <?php if (empty($userEntries)): ?>
                                <div class="no-data">
                                    <i class="fas fa-comments"></i>
                                    <p>Henüz entry yazmamışsınız.</p>
                                    <a href="index.php" class="btn btn-primary">Entry Yazmaya Başla</a>
                                </div>
                            <?php else: ?>
                                <?php foreach ($userEntries as $entry): ?>
                                <div class="entry-item">
                                    <div class="entry-header">
                                        <h4>
                                            <a href="index.php?topic=<?php echo $entry['topic_slug']; ?>">
                                                <?php echo htmlspecialchars($entry['topic_title']); ?>
                                            </a>
                                        </h4>
                                        <span class="entry-date"><?php echo formatDate($entry['created_at']); ?></span>
                                    </div>
                                    <div class="entry-content">
                                        <?php 
                                        $content = htmlspecialchars($entry['content']);
                                        if (strlen($content) > 150) {
                                            echo substr($content, 0, 150) . '...';
                                        } else {
                                            echo $content;
                                        }
                                        ?>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </main>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="assets/js/profile.js"></script>
</body>
</html>