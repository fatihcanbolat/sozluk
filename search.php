<?php
require_once 'config/config.php';
require_once 'classes/Topic.php';
require_once 'classes/Category.php';

$query = sanitize($_GET['q'] ?? '');
$results = [];
$message = '';

if (!empty($query)) {
    $topic = new Topic();
    $results = $topic->searchTopics($query);
    
    if (empty($results)) {
        $message = 'Arama kriterlerinize uygun konu bulunamadı.';
    }
} else {
    $message = 'Lütfen arama terimi girin.';
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Arama Sonuçları - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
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
                        <input type="text" name="q" placeholder="Konu ara..." value="<?php echo htmlspecialchars($query); ?>">
                        <button type="submit"><i class="fas fa-search"></i></button>
                    </form>
                </div>
                
                <!-- Kullanıcı Menüsü -->
                <div class="user-menu">
                    <?php if (isLoggedIn()): ?>
                        <div class="user-info">
                            <span>Hoş geldin, <strong><?php echo $_SESSION['username']; ?></strong></span>
                            <a href="logout.php" class="btn btn-outline">Çıkış</a>
                        </div>
                    <?php else: ?>
                        <div class="auth-buttons">
                            <a href="login.php" class="btn btn-outline">Giriş</a>
                            <a href="register.php" class="btn btn-primary">Kayıt Ol</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </header>

    <!-- Ana İçerik -->
    <main class="main-content">
        <div class="container">
            <div class="search-results">
                <div class="search-header">
                    <h2>Arama Sonuçları</h2>
                    <?php if (!empty($query)): ?>
                        <p>"<strong><?php echo htmlspecialchars($query); ?></strong>" için <?php echo count($results); ?> sonuç bulundu</p>
                    <?php endif; ?>
                </div>
                
                <?php if (!empty($message)): ?>
                    <div class="no-results">
                        <i class="fas fa-search"></i>
                        <p><?php echo $message; ?></p>
                        <?php if (isLoggedIn() && !empty($query)): ?>
                            <p>Bu konu hakkında yeni bir başlık açmak ister misiniz?</p>
                            <button id="createTopicFromSearch" class="btn btn-primary" data-query="<?php echo htmlspecialchars($query); ?>">
                                <i class="fas fa-plus"></i> "<?php echo htmlspecialchars($query); ?>" Konusunu Aç
                            </button>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="results-list">
                        <?php foreach ($results as $result): ?>
                            <div class="result-item">
                                <h3><a href="index.php?topic=<?php echo $result['slug']; ?>"><?php echo htmlspecialchars($result['title']); ?></a></h3>
                                <div class="result-meta">
                                    <span class="category"><?php echo htmlspecialchars($result['category_name']); ?></span>
                                    <span class="author"><?php echo htmlspecialchars($result['created_by_username']); ?></span>
                                    <span class="date"><?php echo formatDate($result['created_at']); ?></span>
                                    <span class="entry-count"><?php echo $result['entry_count']; ?> entry</span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                
                <div class="search-footer">
                    <a href="index.php" class="btn btn-outline">
                        <i class="fas fa-arrow-left"></i> Ana Sayfaya Dön
                    </a>
                </div>
            </div>
        </div>
    </main>

    <!-- Yeni Konu Modal -->
    <div id="newTopicModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Yeni Konu Oluştur</h3>
                <span class="close">&times;</span>
            </div>
            <form id="newTopicForm">
                <div class="form-group">
                    <label for="topicTitle">Konu Başlığı:</label>
                    <input type="text" id="topicTitle" required>
                </div>
                <div class="form-group">
                    <label for="topicCategory">Kategori:</label>
                    <select id="topicCategory" required>
                        <option value="">Kategori Seçin</option>
                        <?php
                        $category = new Category();
                        $categories = $category->getAllCategories();
                        foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="topicContent">İlk Entry:</label>
                    <textarea id="topicContent" rows="4" required minlength="10" maxlength="5000" placeholder="Konu hakkında ilk entry'nizi yazın..."></textarea>
                    <small class="form-help">En az 10 karakter, en fazla 5000 karakter</small>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-outline" id="cancelTopic">İptal</button>
                    <button type="submit" class="btn btn-primary">Konu ve Entry Oluştur</button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="assets/js/script.js"></script>
    <script>
        // Arama sayfasına özel JavaScript
        $(document).ready(function() {
            $('#createTopicFromSearch').click(function() {
                var query = $(this).data('query');
                $('#topicTitle').val(query);
                $('#newTopicModal').show();
            });
            
            // Yeni konu formu (index.php'deki ile aynı)
            $('#newTopicForm').submit(function(e) {
                e.preventDefault();

                var title = $('#topicTitle').val();
                var categoryId = $('#topicCategory').val();
                var content = $('#topicContent').val();

                if (!title || !categoryId || !content) {
                    alert('Lütfen tüm alanları doldurun.');
                    return;
                }

                if (content.length < 10) {
                    alert('İlk entry en az 10 karakter olmalıdır.');
                    return;
                }

                $.ajax({
                    url: 'ajax/create_topic.php',
                    method: 'POST',
                    data: {
                        title: title,
                        category_id: categoryId,
                        content: content
                    },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            if (response.redirect) {
                                window.location.href = response.redirect;
                            } else {
                                location.reload();
                            }
                        } else {
                            // Duplicate konu kontrolü
                            if (response.duplicate && response.existing_topic) {
                                showDuplicateTopicDialog(response.existing_topic, content);
                            } else {
                                alert('Hata: ' + response.message);
                            }
                        }
                    },
                    error: function() {
                        alert('Bir hata oluştu. Lütfen tekrar deneyin.');
                    }
                });
            });
            
            // Modal kapatma
            $('.close, #cancelTopic').click(function() {
                $('#newTopicModal').hide();
            });
            
            $(window).click(function(event) {
                if (event.target.id === 'newTopicModal') {
                    $('#newTopicModal').hide();
                }
            });
        });
        
        // Duplicate konu dialog fonksiyonu
        function showDuplicateTopicDialog(existingTopic, content) {
            var message = 'Bu konu adı zaten mevcut:\n\n';
            message += 'Konu: ' + existingTopic.title + '\n';
            message += 'Kategori: ' + existingTopic.category_name + '\n';
            message += 'Oluşturan: ' + existingTopic.created_by_username + '\n\n';
            message += 'Mevcut konuya entry olarak eklemek ister misiniz?';
            
            if (confirm(message)) {
                // Mevcut konuya entry ekle
                $.ajax({
                    url: 'ajax/add_entry_to_existing_topic.php',
                    method: 'POST',
                    data: {
                        topic_id: existingTopic.id,
                        topic_slug: existingTopic.slug,
                        content: content
                    },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            if (response.redirect) {
                                window.location.href = response.redirect;
                            } else {
                                location.reload();
                            }
                        } else {
                            alert('Hata: ' + response.message);
                        }
                    },
                    error: function() {
                        alert('Bir hata oluştu. Lütfen tekrar deneyin.');
                    }
                });
            }
        }
    </script>
</body>
</html>