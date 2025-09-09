<?php
require_once 'config/config.php';
require_once 'classes/Auth.php';
require_once 'classes/Category.php';
require_once 'classes/Topic.php';

$category = new Category();
$topic = new Topic();

// Kategorileri al
$categories = $category->getAllCategories();

// Konuları al (varsayılan olarak tüm konular)
$topics = $topic->getTopics();

// Seçili kategori kontrolü
$selectedCategory = null;
if (isset($_GET['category'])) {
    $selectedCategory = $category->getCategoryBySlug($_GET['category']);
    if ($selectedCategory) {
        $topics = $topic->getTopics($selectedCategory['id']);
    }
}

// Seçili konu kontrolü
$selectedTopic = null;
$entries = [];
if (isset($_GET['topic'])) {
    $selectedTopic = $topic->getTopicBySlug($_GET['topic']);
    if ($selectedTopic) {
        require_once 'classes/Entry.php';
        $entry = new Entry();
        $entries = $entry->getEntriesByTopic($selectedTopic['id']);
    }
} else {
    // Topic GET parametresi yoksa ve category GET parametresi de yoksa rastgele bir topic'e yönlendir
    if (!isset($_GET['category'])) {
        $randomTopic = $topic->getRandomTopic();
        if ($randomTopic) {
            header('Location: index.php?topic=' . $randomTopic['slug']);
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="tr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo SITE_NAME; ?></title>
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
                    <form id="searchForm" method="GET" action="search.php">
                        <input type="text" id="searchInput" name="q" placeholder="Konu ara..." value="<?php echo isset($_GET['q']) ? htmlspecialchars($_GET['q']) : ''; ?>">
                        <button type="submit"><i class="fas fa-search"></i></button>
                    </form>
                </div>

                <!-- Kullanıcı Menüsü -->
                <div class="user-menu">
                    <?php if (isLoggedIn()): ?>
                        <div class="user-info">
                            <span>Hoş geldin, <strong><?php echo $_SESSION['username']; ?></strong></span>
                            <a href="profile.php" class="btn btn-outline">Hesabım</a>
                            <?php if (Auth::isAdmin()): ?>
                                <a href="admin/index.php" class="btn btn-primary">Admin</a>
                            <?php elseif (Auth::isModerator()): ?>
                                <a href="moderator/index.php" class="btn btn-primary">Moderatör</a>
                            <?php endif; ?>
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

    <!-- Kategoriler -->
    <nav class="categories">
        <div class="container">
            <ul class="category-list">
                <li><a href="index.php" class="<?php echo !isset($_GET['category']) ? 'active' : ''; ?>">Tümü</a></li>
                <?php foreach ($categories as $cat): ?>
                    <li><a href="?category=<?php echo $cat['slug']; ?>" class="<?php echo (isset($selectedCategory) && $selectedCategory['id'] == $cat['id']) ? 'active' : ''; ?>">
                            <?php echo htmlspecialchars($cat['name']); ?>
                            <span class="count">(<?php echo $cat['topic_count']; ?>)</span>
                        </a></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </nav>

    <!-- Ana İçerik -->
    <main class="main-content">
        <div class="container">
            <div class="content-wrapper">
                <!-- Sol Panel - Konu Listesi -->
                <aside class="sidebar">
                    <div class="sidebar-header">
                        <h3>Konular</h3>
                        <?php if (Auth::canCreateTopic()): ?>
                            <button id="newTopicBtn" class="btn btn-primary btn-sm">
                                <i class="fas fa-plus"></i> Yeni Başlık
                            </button>
                        <?php endif; ?>
                    </div>

                    <div class="topic-list">
                        <?php if (empty($topics)): ?>
                            <p class="no-topics">Henüz konu bulunmuyor.</p>
                        <?php else: ?>
                            <?php foreach ($topics as $t): ?>
                                <div class="topic-item <?php echo ($selectedTopic && $selectedTopic['id'] == $t['id']) ? 'active' : ''; ?>">
                                    <a href="?topic=<?php echo $t['slug']; ?><?php echo isset($_GET['category']) ? '&category=' . $_GET['category'] : ''; ?>">
                                        <h4><?php echo htmlspecialchars($t['title'] . ' (' . $t['entry_count'] . ')'); ?></h4>
                                        <div class="topic-meta">
                                            <span class="category"><?php echo $t['category_name']; ?></span>
                                            <!-- <span class="author"><?php echo htmlspecialchars($t['created_by_username']); ?></span> -->
                                            <span class="date"><?php echo formatDate($t['created_at']); ?></span>
                                        </div>
                                    </a>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </aside>

                <!-- Sağ Panel - Konu İçeriği -->
                <section class="content">
                    <?php if ($selectedTopic): ?>
                        <!-- Konu Başlığı -->
                        <div class="topic-header">
                            <h2><?php echo htmlspecialchars($selectedTopic['title']); ?></h2>
                            <div class="topic-info">
                                <span class="category"><?php echo htmlspecialchars($selectedTopic['category_name']); ?></span>
                                <span class="author"><?php echo htmlspecialchars($selectedTopic['created_by_username']); ?></span>
                                <span class="date"><?php echo formatDate($selectedTopic['created_at']); ?></span>
                                <span class="entry-count"><?php echo $selectedTopic['entry_count']; ?> entry</span>
                            </div>
                        </div>

                        <!-- Entryler -->
                        <div class="entries">
                            <?php if (empty($entries)): ?>
                                <p class="no-entries">Bu konuya henüz entry yazılmamış.</p>
                            <?php else: ?>
                                <?php foreach ($entries as $entry): ?>
                                    <div class="entry" data-entry-id="<?php echo $entry['id']; ?>">
                                        <div class="entry-header">
                                            <span class="author"><?php echo htmlspecialchars($entry['username']); ?></span>
                                            <span class="date"><?php echo formatDate($entry['created_at']); ?></span>

                                        </div>
                                        <div class="entry-content" id="entry-content-<?php echo $entry['id']; ?>">
                                            <?php echo nl2br(htmlspecialchars($entry['content'])); ?>
                                        </div>
                                        <?php if (Auth::canEditEntry($entry['user_id'])): ?>
                                            <div class="entry-actions">
                                                <button class="btn-edit-entry" data-entry-id="<?php echo $entry['id']; ?>" title="Entry'yi Düzenle">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>

                        <!-- Yeni Entry Formu -->
                        <?php if (Auth::canCreateEntry()): ?>
                            <div class="new-entry">
                                <h3>Yeni Entry Yaz</h3>
                                <form id="entryForm">
                                    <input type="hidden" id="topicId" value="<?php echo $selectedTopic['id']; ?>">
                                    <textarea id="entryContent" placeholder="Entry'nizi yazın..." rows="4" required></textarea>
                                    <button type="submit" class="btn btn-primary">Entry Gönder</button>
                                </form>
                            </div>
                        <?php elseif (isLoggedIn()): ?>
                            <div class="login-prompt">
                                <?php if (!Auth::isApproved()): ?>
                                    <p>Entry yazmak için hesabınızın onaylanması gerekiyor.</p>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <div class="login-prompt">
                                <p>Entry yazmak için <a href="login.php">giriş yapın</a> veya <a href="register.php">kayıt olun</a>.</p>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <!-- Ana Sayfa İçeriği -->
                        <div class="welcome">
                            <h2>Hoş Geldiniz</h2>
                            <p>Sol panelden bir konu seçin veya yeni bir konu oluşturun.</p>
                            <?php if (!isLoggedIn()): ?>
                                <p>Entry yazmak için <a href="register.php">üye olun</a>.</p>
                            <?php elseif (!Auth::canCreateEntry()): ?>
                                <?php if (!Auth::isApproved()): ?>
                                    <p>Entry yazmak için hesabınızın onaylanması gerekiyor.</p>
                                <?php elseif (!Auth::isEmailVerified()): ?>
                                    <p>Entry yazmak için email adresinizi doğrulamanız gerekiyor.</p>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </section>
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
                    <input type="text" id="topicTitle" required minlength="3" maxlength="255">
                </div>
                <div class="form-group">
                    <label for="topicCategory">Kategori:</label>
                    <select id="topicCategory" required>
                        <option value="">Kategori Seçin</option>
                        <?php foreach ($categories as $cat): ?>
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

    <!-- Entry Düzenleme Modal -->
    <div id="editEntryModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Entry Düzenle</h3>
                <span class="close">&times;</span>
            </div>
            <form id="editEntryForm">
                <input type="hidden" id="editEntryId">
                <div class="form-group">
                    <label for="editEntryContent">Entry İçeriği:</label>
                    <textarea id="editEntryContent" rows="6" required minlength="10" maxlength="5000" placeholder="Entry içeriğinizi yazın..."></textarea>
                    <small class="form-help">En az 10 karakter, en fazla 5000 karakter</small>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-outline" id="cancelEditEntry">İptal</button>
                    <button type="submit" class="btn btn-primary">Entry'yi Güncelle</button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="assets/js/script.js"></script>
</body>

</html>