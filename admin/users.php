<?php
require_once '../config/config.php';
require_once '../classes/Auth.php';
require_once '../classes/User.php';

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

// Sayfalama
$page = (int)($_GET['page'] ?? 1);
$limit = 20;
$offset = ($page - 1) * $limit;

// Filtreleme
$filter = $_GET['filter'] ?? 'all';
$search = sanitize($_GET['search'] ?? '');

// Kullanıcıları al
$users = $user->getAllUsers($limit, $offset);
$totalUsers = count($user->getAllUsers(1000, 0));
$totalPages = ceil($totalUsers / $limit);

// Onay bekleyen kullanıcılar
$pendingUsers = $user->getPendingUsers();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kullanıcı Yönetimi - Admin Panel</title>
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
                    <li>
                        <a href="index.php">
                            <i class="fas fa-tachometer-alt"></i>
                            Dashboard
                        </a>
                    </li>
                    <li class="active">
                        <a href="users.php">
                            <i class="fas fa-users"></i>
                            Kullanıcılar
                            <?php if (count($pendingUsers) > 0): ?>
                                <span class="badge"><?php echo count($pendingUsers); ?></span>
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
                    <h1>Kullanıcı Yönetimi</h1>
                    <p>Toplam <?php echo $totalUsers; ?> kullanıcı</p>
                </div>
                <div class="header-right">
                    <a href="../logout.php" class="btn btn-outline">
                        <i class="fas fa-sign-out-alt"></i> Çıkış
                    </a>
                </div>
            </header>

            <!-- Content -->
            <div class="admin-content">
                <!-- Filtreler -->
                <div class="admin-section">
                    <div class="section-header">
                        <h2>Filtreler</h2>
                    </div>
                    
                    <div class="filters">
                        <form method="GET" class="filter-form">
                            <div class="filter-group">
                                <label>Durum:</label>
                                <select name="filter">
                                    <option value="all" <?php echo $filter === 'all' ? 'selected' : ''; ?>>Tümü</option>
                                    <option value="pending" <?php echo $filter === 'pending' ? 'selected' : ''; ?>>Onay Bekleyen</option>
                                    <option value="approved" <?php echo $filter === 'approved' ? 'selected' : ''; ?>>Onaylı</option>
                                    <option value="admin" <?php echo $filter === 'admin' ? 'selected' : ''; ?>>Admin</option>
                                    <option value="moderator" <?php echo $filter === 'moderator' ? 'selected' : ''; ?>>Moderatör</option>
                                </select>
                            </div>
                            
                            <div class="filter-group">
                                <label>Arama:</label>
                                <input type="text" name="search" placeholder="Kullanıcı adı veya email..." value="<?php echo htmlspecialchars($search); ?>">
                            </div>
                            
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-search"></i> Filtrele
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Kullanıcı Listesi -->
                <div class="admin-section">
                    <div class="section-header">
                        <h2>Kullanıcılar</h2>
                    </div>
                    
                    <div class="users-table">
                        <?php if (empty($users)): ?>
                            <div class="no-data">
                                <i class="fas fa-users"></i>
                                <p>Kullanıcı bulunamadı.</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($users as $userData): ?>
                            <div class="user-row">
                                <div class="user-info">
                                    <div class="user-avatar">
                                        <?php if ($userData['profile_image']): ?>
                                            <img src="<?php echo htmlspecialchars($userData['profile_image']); ?>" alt="Avatar">
                                        <?php else: ?>
                                            <i class="fas fa-user"></i>
                                        <?php endif; ?>
                                    </div>
                                    <div class="user-details">
                                        <h4><?php echo htmlspecialchars($userData['username']); ?></h4>
                                        <p><?php echo htmlspecialchars($userData['email']); ?></p>
                                        <small>Kayıt: <?php echo formatDate($userData['created_at']); ?></small>
                                        <?php if ($userData['last_login']): ?>
                                            <small>Son giriş: <?php echo formatDate($userData['last_login']); ?></small>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <div class="user-status">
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
                                
                                <div class="user-actions">
                                    <?php if (!$userData['is_approved']): ?>
                                        <button class="btn btn-success btn-sm approve-user" data-user-id="<?php echo $userData['id']; ?>">
                                            <i class="fas fa-check"></i> Onayla
                                        </button>
                                        <button class="btn btn-danger btn-sm reject-user" data-user-id="<?php echo $userData['id']; ?>">
                                            <i class="fas fa-times"></i> Reddet
                                        </button>
                                    <?php endif; ?>
                                    
                                    <button class="btn btn-warning btn-sm change-role" 
                                            data-user-id="<?php echo $userData['id']; ?>" 
                                            data-current-role="<?php echo $userData['role']; ?>">
                                        <i class="fas fa-user-tag"></i> Rol Değiştir
                                    </button>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Sayfalama -->
                    <?php if ($totalPages > 1): ?>
                    <div class="pagination">
                        <?php if ($page > 1): ?>
                            <a href="?page=<?php echo $page - 1; ?>&filter=<?php echo $filter; ?>&search=<?php echo urlencode($search); ?>" class="btn btn-outline">
                                <i class="fas fa-chevron-left"></i> Önceki
                            </a>
                        <?php endif; ?>
                        
                        <span class="page-info">
                            Sayfa <?php echo $page; ?> / <?php echo $totalPages; ?>
                        </span>
                        
                        <?php if ($page < $totalPages): ?>
                            <a href="?page=<?php echo $page + 1; ?>&filter=<?php echo $filter; ?>&search=<?php echo urlencode($search); ?>" class="btn btn-outline">
                                Sonraki <i class="fas fa-chevron-right"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="assets/js/admin.js"></script>
</body>
</html>