<?php
require_once '../config/config.php';
require_once '../classes/Auth.php';
require_once '../classes/User.php';
require_once '../classes/SiteSettings.php';
require_once '../classes/Category.php';

// Basit admin kontrolü
if (!Auth::isLoggedIn()) {
    header('Location: ../login.php');
    exit;
}

$currentUser = Auth::getCurrentUser();
if (!$currentUser || $currentUser['role'] !== 'admin') {
    $_SESSION['error'] = 'Bu sayfaya erişim yetkiniz yok.';
    header('Location: ../index.php');
    exit;
}

$user = new User();
$siteSettings = new SiteSettings();
$category = new Category();

// İstatistikler
$totalUsers = count($user->getAllUsers(1000, 0));
$pendingUsers = count($user->getPendingUsers());
$categories = $category->getAllCategories();
$totalCategories = count($categories);

// Son kullanıcılar
$recentUsers = $user->getAllUsers(10, 0);

// Site ayarları
$settings = $siteSettings->getAllSettings();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="assets/css/admin.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <div class="admin-layout">
        <!-- Sidebar -->
        <aside class="admin-sidebar">
            <div class="sidebar-header">
                <h2><i class="fas fa-cog"></i> Admin Panel</h2>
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
                            <?php if ($pendingUsers > 0): ?>
                                <span class="badge"><?php echo $pendingUsers; ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li>
                        <a href="categories.php">
                            <i class="fas fa-tags"></i>
                            Kategoriler
                        </a>
                    </li>
                    <li>
                        <a href="settings.php">
                            <i class="fas fa-cog"></i>
                            Site Ayarları
                        </a>
                    </li>
                    <li>
                        <a href="entries.php">
                            <i class="fas fa-comments"></i>
                            Entryler
                        </a>
                    </li>
                </ul>
            </nav>
            
            <div class="sidebar-footer">
                <a href="../index.php" class="btn btn-outline">
                    <i class="fas fa-home"></i> Ana Site
                </a>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="admin-main">
            <!-- Header -->
            <header class="admin-header">
                <div class="header-left">
                    <h1>Dashboard</h1>
                    <p>Hoş geldin, <?php echo $_SESSION['username']; ?></p>
                </div>
                <div class="header-right">
                    <a href="../logout.php" class="btn btn-outline">
                        <i class="fas fa-sign-out-alt"></i> Çıkış
                    </a>
                </div>
            </header>

            <!-- Content -->
            <div class="admin-content">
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
                            <h3><?php echo $pendingUsers; ?></h3>
                            <p>Onay Bekleyen</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-tags"></i>
                        </div>
                        <div class="stat-content">
                            <h3><?php echo $totalCategories; ?></h3>
                            <p>Kategori</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-comments"></i>
                        </div>
                        <div class="stat-content">
                            <h3>0</h3>
                            <p>Toplam Entry</p>
                        </div>
                    </div>
                </div>

                <!-- Onay Bekleyen Kullanıcılar -->
                <?php if ($pendingUsers > 0): ?>
                <div class="admin-section">
                    <div class="section-header">
                        <h2>Onay Bekleyen Kullanıcılar</h2>
                        <a href="users.php" class="btn btn-primary">Tümünü Gör</a>
                    </div>
                    
                    <div class="pending-users">
                        <?php 
                        $pendingUsersList = $user->getPendingUsers();
                        foreach (array_slice($pendingUsersList, 0, 5) as $pendingUser): 
                        ?>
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

                <!-- Son Kullanıcılar -->
                <div class="admin-section">
                    <div class="section-header">
                        <h2>Son Kayıt Olan Kullanıcılar</h2>
                        <a href="users.php" class="btn btn-outline">Tümünü Gör</a>
                    </div>
                    
                    <div class="recent-users">
                        <?php foreach ($recentUsers as $recentUser): ?>
                        <div class="user-item">
                            <div class="user-info">
                                <h4><?php echo htmlspecialchars($recentUser['username']); ?></h4>
                                <p><?php echo htmlspecialchars($recentUser['email']); ?></p>
                                <small><?php echo formatDate($recentUser['created_at']); ?></small>
                            </div>
                            <div class="user-status">
                                <span class="role-badge role-<?php echo $recentUser['role']; ?>">
                                    <?php echo ucfirst($recentUser['role']); ?>
                                </span>
                                <?php if ($recentUser['is_approved']): ?>
                                    <span class="status-badge approved">Onaylı</span>
                                <?php else: ?>
                                    <span class="status-badge pending">Bekliyor</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="assets/js/admin.js"></script>
</body>
</html>