<?php
require_once '../config/config.php';
require_once '../classes/Auth.php';
require_once '../classes/User.php';
require_once '../classes/Entry.php';
require_once '../classes/Topic.php';

// Moderatör yetkisi kontrolü
if (!Auth::isLoggedIn()) {
    header('Location: ../login.php');
    exit;
}

$currentUser = Auth::getCurrentUser();
if (!$currentUser || !in_array($currentUser['role'], ['moderator', 'admin'])) {
    $_SESSION['error'] = 'Bu sayfaya erişim yetkiniz yok.';
    header('Location: ../index.php');
    exit;
}

$user = new User();
$entry = new Entry();
$topic = new Topic();

// İstatistikler
$pendingUsers = $user->getPendingUsers();
$totalUsers = count($user->getAllUsers(1000, 0));

// Son entryler
try {
    $database = new Database();
    $db = $database->getConnection();
    
    $stmt = $db->prepare("SELECT e.*, u.username, t.title as topic_title, t.slug as topic_slug 
                         FROM entries e 
                         LEFT JOIN users u ON e.user_id = u.id 
                         LEFT JOIN topics t ON e.topic_id = t.id 
                         WHERE e.is_deleted = 0 
                         ORDER BY e.created_at DESC 
                         LIMIT 10");
    $stmt->execute();
    $recentEntries = $stmt->fetchAll();
    
} catch(PDOException $e) {
    $recentEntries = [];
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Moderatör Panel - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="assets/css/moderator.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <div class="moderator-layout">
        <!-- Sidebar -->
        <aside class="moderator-sidebar">
            <div class="sidebar-header">
                <h2><i class="fas fa-shield-alt"></i> Moderatör Panel</h2>
            </div>
            
            <nav class="sidebar-nav">
                <ul>
                    <li class="active">
                        <a href="index.php">
                            <i class="fas fa-tachometer-alt"></i>
                            Dashboard
                        </a>
                    </li>
                    <li>
                        <a href="users.php">
                            <i class="fas fa-users"></i>
                            Kullanıcılar
                            <?php if (count($pendingUsers) > 0): ?>
                                <span class="badge"><?php echo count($pendingUsers); ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li>
                        <a href="entries.php">
                            <i class="fas fa-comments"></i>
                            Entryler
                        </a>
                    </li>
                    <li>
                        <a href="reports.php">
                            <i class="fas fa-flag"></i>
                            Şikayetler
                        </a>
                    </li>
                </ul>
            </nav>
            
            <div class="sidebar-footer">
                <a href="../index.php" class="btn btn-outline">
                    <i class="fas fa-home"></i> Ana Site
                </a>
                <?php if ($currentUser['role'] === 'admin'): ?>
                    <a href="../admin/index.php" class="btn btn-primary">
                        <i class="fas fa-cog"></i> Admin Panel
                    </a>
                <?php endif; ?>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="moderator-main">
            <!-- Header -->
            <header class="moderator-header">
                <div class="header-left">
                    <h1>Moderatör Dashboard</h1>
                    <p>Hoş geldin, <?php echo $_SESSION['username']; ?></p>
                </div>
                <div class="header-right">
                    <a href="../logout.php" class="btn btn-outline">
                        <i class="fas fa-sign-out-alt"></i> Çıkış
                    </a>
                </div>
            </header>

            <!-- Content -->
            <div class="moderator-content">
                <!-- İstatistik Kartları -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stat-content">
                            <h3><?php echo $totalUsers; ?></h3>
                            <p>Toplam Kullanıcı</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon pending">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="stat-content">
                            <h3><?php echo count($pendingUsers); ?></h3>
                            <p>Onay Bekleyen</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-comments"></i>
                        </div>
                        <div class="stat-content">
                            <h3><?php echo count($recentEntries); ?></h3>
                            <p>Son Entryler</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-flag"></i>
                        </div>
                        <div class="stat-content">
                            <h3>0</h3>
                            <p>Bekleyen Şikayet</p>
                        </div>
                    </div>
                </div>

                <!-- Onay Bekleyen Kullanıcılar -->
                <?php if (count($pendingUsers) > 0): ?>
                <div class="moderator-section">
                    <div class="section-header">
                        <h2>Onay Bekleyen Kullanıcılar</h2>
                        <a href="users.php" class="btn btn-primary">Tümünü Gör</a>
                    </div>
                    
                    <div class="pending-users">
                        <?php foreach (array_slice($pendingUsers, 0, 5) as $pendingUser): ?>
                        <div class="user-item">
                            <div class="user-info">
                                <h4><?php echo htmlspecialchars($pendingUser['username']); ?></h4>
                                <p><?php echo htmlspecialchars($pendingUser['email']); ?></p>
                                <small><?php echo formatDate($pendingUser['created_at']); ?></small>
                            </div>
                            <div class="user-actions">
                                <button class="btn btn-success btn-sm approve-user" data-user-id="<?php echo $pendingUser['id']; ?>">
                                    <i class="fas fa-check"></i> Onayla
                                </button>
                                <button class="btn btn-danger btn-sm reject-user" data-user-id="<?php echo $pendingUser['id']; ?>">
                                    <i class="fas fa-times"></i> Reddet
                                </button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Son Entryler -->
                <div class="moderator-section">
                    <div class="section-header">
                        <h2>Son Entryler</h2>
                        <a href="entries.php" class="btn btn-outline">Tümünü Gör</a>
                    </div>
                    
                    <div class="recent-entries">
                        <?php if (empty($recentEntries)): ?>
                            <div class="no-data">
                                <i class="fas fa-comments"></i>
                                <p>Henüz entry bulunmuyor.</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($recentEntries as $entryData): ?>
                            <div class="entry-item">
                                <div class="entry-content">
                                    <h4>
                                        <a href="../index.php?topic=<?php echo $entryData['topic_slug']; ?>" target="_blank">
                                            <?php echo htmlspecialchars($entryData['topic_title']); ?>
                                        </a>
                                    </h4>
                                    <p><?php echo htmlspecialchars(substr($entryData['content'], 0, 100)) . '...'; ?></p>
                                    <div class="entry-meta">
                                        <span class="author"><?php echo htmlspecialchars($entryData['username']); ?></span>
                                        <span class="date"><?php echo formatDate($entryData['created_at']); ?></span>
                                    </div>
                                </div>
                                <div class="entry-actions">
                                    <button class="btn btn-warning btn-sm edit-entry" 
                                            data-entry-id="<?php echo $entryData['id']; ?>"
                                            data-current-content="<?php echo htmlspecialchars($entryData['content']); ?>">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn btn-danger btn-sm delete-entry" 
                                            data-entry-id="<?php echo $entryData['id']; ?>">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Entry Düzenleme Modal -->
    <div id="editEntryModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Entry Düzenle</h3>
                <span class="close">&times;</span>
            </div>
            <form id="editEntryForm">
                <input type="hidden" id="editEntryId" name="entry_id">
                <div class="form-group">
                    <label for="editEntryContent">Entry İçeriği:</label>
                    <textarea id="editEntryContent" name="content" rows="6" required></textarea>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-outline" id="cancelEditEntry">İptal</button>
                    <button type="submit" class="btn btn-primary">Güncelle</button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="assets/js/moderator.js"></script>
</body>
</html>