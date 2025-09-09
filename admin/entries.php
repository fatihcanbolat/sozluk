<?php
require_once '../config/config.php';
require_once '../classes/Auth.php';
require_once '../classes/Entry.php';
require_once '../classes/Topic.php';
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

$entry = new Entry();
$topic = new Topic();
$user = new User();

// Sayfalama
$page = (int)($_GET['page'] ?? 1);
$limit = 20;
$offset = ($page - 1) * $limit;

// Filtreleme
$filter = $_GET['filter'] ?? 'all';
$search = sanitize($_GET['search'] ?? '');

// Entryleri al
$entries = [];
$totalEntries = 0;

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Toplam entry sayısı
    $countSql = "SELECT COUNT(*) as count FROM entries WHERE is_deleted = 0";
    $countParams = [];
    
    if ($search) {
        $countSql .= " AND content LIKE ?";
        $countParams[] = '%' . $search . '%';
    }
    
    $stmt = $db->prepare($countSql);
    $stmt->execute($countParams);
    $totalEntries = $stmt->fetch()['count'];
    
    // Entryleri al
    $sql = "SELECT e.*, u.username, t.title as topic_title, t.slug as topic_slug 
            FROM entries e 
            LEFT JOIN users u ON e.user_id = u.id 
            LEFT JOIN topics t ON e.topic_id = t.id 
            WHERE e.is_deleted = 0";
    $params = [];
    
    if ($search) {
        $sql .= " AND e.content LIKE ?";
        $params[] = '%' . $search . '%';
    }
    
    $sql .= " ORDER BY e.created_at DESC LIMIT ? OFFSET ?";
    $params[] = $limit;
    $params[] = $offset;
    
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $entries = $stmt->fetchAll();
    
} catch(PDOException $e) {
    $error = 'Entryler yüklenirken hata oluştu.';
}

$totalPages = ceil($totalEntries / $limit);
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Entry Yönetimi - Admin Panel</title>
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
                    <li>
                        <a href="users.php">
                            <i class="fas fa-users"></i>
                            Kullanıcılar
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
                    <li class="active">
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
                    <h1>Entry Yönetimi</h1>
                    <p>Toplam <?php echo $totalEntries; ?> entry</p>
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
                                <label>Arama:</label>
                                <input type="text" name="search" placeholder="Entry içeriğinde ara..." value="<?php echo htmlspecialchars($search); ?>">
                            </div>
                            
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-search"></i> Filtrele
                            </button>
                            
                            <?php if ($search): ?>
                                <a href="entries.php" class="btn btn-outline">
                                    <i class="fas fa-times"></i> Temizle
                                </a>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>

                <!-- Entry Listesi -->
                <div class="admin-section">
                    <div class="section-header">
                        <h2>Entryler</h2>
                    </div>
                    
                    <div class="entries-table">
                        <?php if (empty($entries)): ?>
                            <div class="no-data">
                                <i class="fas fa-comments"></i>
                                <p>Entry bulunamadı.</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($entries as $entryData): ?>
                            <div class="entry-row">
                                <div class="entry-content">
                                    <div class="entry-header">
                                        <h4>
                                            <a href="../index.php?topic=<?php echo $entryData['topic_slug']; ?>" target="_blank">
                                                <?php echo htmlspecialchars($entryData['topic_title']); ?>
                                            </a>
                                        </h4>
                                        <div class="entry-meta">
                                            <span class="author">
                                                <i class="fas fa-user"></i>
                                                <?php echo htmlspecialchars($entryData['username']); ?>
                                            </span>
                                            <span class="date">
                                                <i class="fas fa-clock"></i>
                                                <?php echo formatDate($entryData['created_at']); ?>
                                            </span>
                                        </div>
                                    </div>
                                    
                                    <div class="entry-text">
                                        <?php 
                                        $content = htmlspecialchars($entryData['content']);
                                        if (strlen($content) > 200) {
                                            echo substr($content, 0, 200) . '...';
                                        } else {
                                            echo $content;
                                        }
                                        ?>
                                    </div>
                                </div>
                                
                                <div class="entry-actions">
                                    <button class="btn btn-warning btn-sm edit-entry" 
                                            data-entry-id="<?php echo $entryData['id']; ?>"
                                            data-current-content="<?php echo htmlspecialchars($entryData['content']); ?>">
                                        <i class="fas fa-edit"></i> Düzenle
                                    </button>
                                    <button class="btn btn-danger btn-sm delete-entry" 
                                            data-entry-id="<?php echo $entryData['id']; ?>">
                                        <i class="fas fa-trash"></i> Sil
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
                            <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>" class="btn btn-outline">
                                <i class="fas fa-chevron-left"></i> Önceki
                            </a>
                        <?php endif; ?>
                        
                        <span class="page-info">
                            Sayfa <?php echo $page; ?> / <?php echo $totalPages; ?>
                        </span>
                        
                        <?php if ($page < $totalPages): ?>
                            <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>" class="btn btn-outline">
                                Sonraki <i class="fas fa-chevron-right"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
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
    <script src="assets/js/admin.js"></script>
    <script>
        $(document).ready(function() {
            // Entry düzenleme modal
            $('.edit-entry').click(function() {
                var entryId = $(this).data('entry-id');
                var currentContent = $(this).data('current-content');
                
                $('#editEntryId').val(entryId);
                $('#editEntryContent').val(currentContent);
                
                $('#editEntryModal').show();
            });
            
            $('.close, #cancelEditEntry').click(function() {
                $('#editEntryModal').hide();
            });
            
            // Entry düzenleme formu
            $('#editEntryForm').submit(function(e) {
                e.preventDefault();
                
                var entryId = $('#editEntryId').val();
                var content = $('#editEntryContent').val();
                
                $.ajax({
                    url: 'ajax/edit_entry.php',
                    method: 'POST',
                    data: {
                        entry_id: entryId,
                        content: content
                    },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            alert('Entry güncellendi!');
                            location.reload();
                        } else {
                            alert('Hata: ' + response.message);
                        }
                    },
                    error: function() {
                        alert('Bir hata oluştu. Lütfen tekrar deneyin.');
                    }
                });
            });
        });
    </script>
</body>
</html>