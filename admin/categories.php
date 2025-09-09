<?php
require_once '../config/config.php';
require_once '../classes/Auth.php';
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

$category = new Category();
$categories = $category->getAllCategories();

// Yeni kategori ekleme
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add_category') {
        $name = sanitize($_POST['name'] ?? '');
        $slug = sanitize($_POST['slug'] ?? '');
        $description = sanitize($_POST['description'] ?? '');
        
        if (empty($name) || empty($slug)) {
            $error = 'Kategori adı ve slug gereklidir.';
        } else {
            // Slug'ı otomatik oluştur
            if (empty($slug)) {
                $slug = generateSlug($name);
            }
            
            try {
                $database = new Database();
                $db = $database->getConnection();
                
                $stmt = $db->prepare("INSERT INTO categories (name, slug, description) VALUES (?, ?, ?)");
                $stmt->execute([$name, $slug, $description]);
                
                $message = 'Kategori başarıyla eklendi!';
                $categories = $category->getAllCategories(); // Listeyi yenile
            } catch(PDOException $e) {
                $error = 'Kategori eklenirken hata oluştu.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kategori Yönetimi - Admin Panel</title>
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
                    <li class="active">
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
                    <h1>Kategori Yönetimi</h1>
                    <p>Toplam <?php echo count($categories); ?> kategori</p>
                </div>
                <div class="header-right">
                    <button id="addCategoryBtn" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Yeni Kategori
                    </button>
                    <a href="../logout.php" class="btn btn-outline">
                        <i class="fas fa-sign-out-alt"></i> Çıkış
                    </a>
                </div>
            </header>

            <!-- Content -->
            <div class="admin-content">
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

                <!-- Kategori Listesi -->
                <div class="admin-section">
                    <div class="section-header">
                        <h2>Kategoriler</h2>
                    </div>
                    
                    <div class="categories-table">
                        <?php if (empty($categories)): ?>
                            <div class="no-data">
                                <i class="fas fa-tags"></i>
                                <p>Henüz kategori bulunmuyor.</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($categories as $cat): ?>
                            <div class="category-row">
                                <div class="category-info">
                                    <h4><?php echo htmlspecialchars($cat['name']); ?></h4>
                                    <p><?php echo htmlspecialchars($cat['description']); ?></p>
                                    <small>Slug: <?php echo htmlspecialchars($cat['slug']); ?></small>
                                </div>
                                
                                <div class="category-stats">
                                    <span class="stat-badge">
                                        <i class="fas fa-comments"></i>
                                        <?php echo $cat['topic_count']; ?> konu
                                    </span>
                                </div>
                                
                                <div class="category-actions">
                                    <button class="btn btn-warning btn-sm edit-category" 
                                            data-category-id="<?php echo $cat['id']; ?>"
                                            data-category-name="<?php echo htmlspecialchars($cat['name']); ?>"
                                            data-category-slug="<?php echo htmlspecialchars($cat['slug']); ?>"
                                            data-category-description="<?php echo htmlspecialchars($cat['description']); ?>">
                                        <i class="fas fa-edit"></i> Düzenle
                                    </button>
                                    <button class="btn btn-danger btn-sm delete-category" 
                                            data-category-id="<?php echo $cat['id']; ?>"
                                            data-category-name="<?php echo htmlspecialchars($cat['name']); ?>">
                                        <i class="fas fa-trash"></i> Sil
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

    <!-- Yeni Kategori Modal -->
    <div id="addCategoryModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Yeni Kategori Ekle</h3>
                <span class="close">&times;</span>
            </div>
            <form method="POST" id="addCategoryForm">
                <input type="hidden" name="action" value="add_category">
                <div class="form-group">
                    <label for="categoryName">Kategori Adı:</label>
                    <input type="text" id="categoryName" name="name" required>
                </div>
                <div class="form-group">
                    <label for="categorySlug">Slug:</label>
                    <input type="text" id="categorySlug" name="slug" placeholder="Otomatik oluşturulacak">
                </div>
                <div class="form-group">
                    <label for="categoryDescription">Açıklama:</label>
                    <textarea id="categoryDescription" name="description" rows="3"></textarea>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-outline" id="cancelAddCategory">İptal</button>
                    <button type="submit" class="btn btn-primary">Kategori Ekle</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Düzenleme Modal -->
    <div id="editCategoryModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Kategori Düzenle</h3>
                <span class="close">&times;</span>
            </div>
            <form id="editCategoryForm">
                <input type="hidden" id="editCategoryId" name="category_id">
                <div class="form-group">
                    <label for="editCategoryName">Kategori Adı:</label>
                    <input type="text" id="editCategoryName" name="name" required>
                </div>
                <div class="form-group">
                    <label for="editCategorySlug">Slug:</label>
                    <input type="text" id="editCategorySlug" name="slug" required>
                </div>
                <div class="form-group">
                    <label for="editCategoryDescription">Açıklama:</label>
                    <textarea id="editCategoryDescription" name="description" rows="3"></textarea>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-outline" id="cancelEditCategory">İptal</button>
                    <button type="submit" class="btn btn-primary">Güncelle</button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="assets/js/admin.js"></script>
    <script>
        $(document).ready(function() {
            // Yeni kategori modal
            $('#addCategoryBtn').click(function() {
                $('#addCategoryModal').show();
            });
            
            $('.close, #cancelAddCategory').click(function() {
                $('#addCategoryModal').hide();
            });
            
            // Düzenleme modal
            $('.edit-category').click(function() {
                var categoryId = $(this).data('category-id');
                var categoryName = $(this).data('category-name');
                var categorySlug = $(this).data('category-slug');
                var categoryDescription = $(this).data('category-description');
                
                $('#editCategoryId').val(categoryId);
                $('#editCategoryName').val(categoryName);
                $('#editCategorySlug').val(categorySlug);
                $('#editCategoryDescription').val(categoryDescription);
                
                $('#editCategoryModal').show();
            });
            
            $('.close, #cancelEditCategory').click(function() {
                $('#editCategoryModal').hide();
            });
            
            // Kategori düzenleme formu
            $('#editCategoryForm').submit(function(e) {
                e.preventDefault();
                
                var categoryId = $('#editCategoryId').val();
                var name = $('#editCategoryName').val();
                var slug = $('#editCategorySlug').val();
                var description = $('#editCategoryDescription').val();
                
                $.ajax({
                    url: 'ajax/update_category.php',
                    method: 'POST',
                    data: {
                        category_id: categoryId,
                        name: name,
                        slug: slug,
                        description: description
                    },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            alert('Kategori güncellendi!');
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
            
            // Slug otomatik oluşturma
            $('#categoryName').on('input', function() {
                var name = $(this).val();
                var slug = name.toLowerCase()
                    .replace(/ç/g, 'c')
                    .replace(/ğ/g, 'g')
                    .replace(/ı/g, 'i')
                    .replace(/ö/g, 'o')
                    .replace(/ş/g, 's')
                    .replace(/ü/g, 'u')
                    .replace(/[^a-z0-9\s-]/g, '')
                    .replace(/\s+/g, '-')
                    .replace(/-+/g, '-')
                    .trim('-');
                $('#categorySlug').val(slug);
            });
        });
    </script>
</body>
</html>