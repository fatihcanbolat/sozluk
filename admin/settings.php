<?php
require_once '../config/config.php';
require_once '../classes/Auth.php';
require_once '../classes/SiteSettings.php';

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

$siteSettings = new SiteSettings();
$settings = $siteSettings->getAllSettings();

// Ayarları grupla
$groupedSettings = [];
foreach ($settings as $setting) {
    $group = 'genel';
    if (strpos($setting['setting_key'], 'smtp_') !== false) {
        $group = 'smtp';
    } elseif (strpos($setting['setting_key'], 'email') !== false) {
        $group = 'email';
    } elseif (strpos($setting['setting_key'], 'registration') !== false) {
        $group = 'kayit';
    } elseif (strpos($setting['setting_key'], 'max_') !== false) {
        $group = 'limitler';
    }
    
    $groupedSettings[$group][] = $setting;
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $updateSettings = [];
    
    foreach ($_POST as $key => $value) {
        if ($key !== 'submit' && strpos($key, 'setting_') === 0) {
            $settingKey = str_replace('setting_', '', $key);
            $updateSettings[$settingKey] = $value;
        }
    }
    
    if ($siteSettings->updateSettings($updateSettings)) {
        $message = 'Ayarlar başarıyla güncellendi!';
        $settings = $siteSettings->getAllSettings(); // Listeyi yenile
    } else {
        $error = 'Ayarlar güncellenirken hata oluştu.';
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Site Ayarları - Admin Panel</title>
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
                    <li class="active">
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
                    <h1>Site Ayarları</h1>
                    <p>Site genel ayarlarını yönetin</p>
                </div>
                <div class="header-right">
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

                <form method="POST" class="settings-form">
                    <!-- Genel Ayarlar -->
                    <div class="admin-section">
                        <div class="section-header">
                            <h2><i class="fas fa-globe"></i> Genel Ayarlar</h2>
                        </div>
                        
                        <div class="settings-grid">
                            <?php 
                            $genelSettings = $groupedSettings['genel'] ?? [];
                            foreach ($genelSettings as $setting): 
                            ?>
                            <div class="setting-item">
                                <label for="setting_<?php echo $setting['setting_key']; ?>">
                                    <?php echo htmlspecialchars($setting['description']); ?>
                                </label>
                                
                                <?php if ($setting['setting_type'] === 'textarea'): ?>
                                    <textarea 
                                        id="setting_<?php echo $setting['setting_key']; ?>" 
                                        name="setting_<?php echo $setting['setting_key']; ?>" 
                                        rows="3"
                                    ><?php echo htmlspecialchars($setting['setting_value']); ?></textarea>
                                <?php elseif ($setting['setting_type'] === 'boolean'): ?>
                                    <select 
                                        id="setting_<?php echo $setting['setting_key']; ?>" 
                                        name="setting_<?php echo $setting['setting_key']; ?>"
                                    >
                                        <option value="1" <?php echo $setting['setting_value'] == '1' ? 'selected' : ''; ?>>Açık</option>
                                        <option value="0" <?php echo $setting['setting_value'] == '0' ? 'selected' : ''; ?>>Kapalı</option>
                                    </select>
                                <?php else: ?>
                                    <input 
                                        type="text" 
                                        id="setting_<?php echo $setting['setting_key']; ?>" 
                                        name="setting_<?php echo $setting['setting_key']; ?>" 
                                        value="<?php echo htmlspecialchars($setting['setting_value']); ?>"
                                    >
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Kayıt Ayarları -->
                    <div class="admin-section">
                        <div class="section-header">
                            <h2><i class="fas fa-user-plus"></i> Kayıt Ayarları</h2>
                        </div>
                        
                        <div class="settings-grid">
                            <?php 
                            $kayitSettings = $groupedSettings['kayit'] ?? [];
                            foreach ($kayitSettings as $setting): 
                            ?>
                            <div class="setting-item">
                                <label for="setting_<?php echo $setting['setting_key']; ?>">
                                    <?php echo htmlspecialchars($setting['description']); ?>
                                </label>
                                
                                <?php if ($setting['setting_type'] === 'boolean'): ?>
                                    <select 
                                        id="setting_<?php echo $setting['setting_key']; ?>" 
                                        name="setting_<?php echo $setting['setting_key']; ?>"
                                    >
                                        <option value="1" <?php echo $setting['setting_value'] == '1' ? 'selected' : ''; ?>>Açık</option>
                                        <option value="0" <?php echo $setting['setting_value'] == '0' ? 'selected' : ''; ?>>Kapalı</option>
                                    </select>
                                <?php else: ?>
                                    <input 
                                        type="text" 
                                        id="setting_<?php echo $setting['setting_key']; ?>" 
                                        name="setting_<?php echo $setting['setting_key']; ?>" 
                                        value="<?php echo htmlspecialchars($setting['setting_value']); ?>"
                                    >
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Email Ayarları -->
                    <div class="admin-section">
                        <div class="section-header">
                            <h2><i class="fas fa-envelope"></i> Email Ayarları</h2>
                        </div>
                        
                        <div class="settings-grid">
                            <?php 
                            $emailSettings = $groupedSettings['email'] ?? [];
                            foreach ($emailSettings as $setting): 
                            ?>
                            <div class="setting-item">
                                <label for="setting_<?php echo $setting['setting_key']; ?>">
                                    <?php echo htmlspecialchars($setting['description']); ?>
                                </label>
                                
                                <?php if ($setting['setting_type'] === 'boolean'): ?>
                                    <select 
                                        id="setting_<?php echo $setting['setting_key']; ?>" 
                                        name="setting_<?php echo $setting['setting_key']; ?>"
                                    >
                                        <option value="1" <?php echo $setting['setting_value'] == '1' ? 'selected' : ''; ?>>Açık</option>
                                        <option value="0" <?php echo $setting['setting_value'] == '0' ? 'selected' : ''; ?>>Kapalı</option>
                                    </select>
                                <?php else: ?>
                                    <input 
                                        type="text" 
                                        id="setting_<?php echo $setting['setting_key']; ?>" 
                                        name="setting_<?php echo $setting['setting_key']; ?>" 
                                        value="<?php echo htmlspecialchars($setting['setting_value']); ?>"
                                    >
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- SMTP Ayarları -->
                    <div class="admin-section">
                        <div class="section-header">
                            <h2><i class="fas fa-server"></i> SMTP Ayarları</h2>
                            <p>Email gönderimi için SMTP sunucu ayarları</p>
                        </div>
                        
                        <div class="settings-grid">
                            <?php 
                            $smtpSettings = $groupedSettings['smtp'] ?? [];
                            foreach ($smtpSettings as $setting): 
                            ?>
                            <div class="setting-item">
                                <label for="setting_<?php echo $setting['setting_key']; ?>">
                                    <?php echo htmlspecialchars($setting['description']); ?>
                                </label>
                                
                                <?php if ($setting['setting_key'] === 'smtp_encryption'): ?>
                                    <select 
                                        id="setting_<?php echo $setting['setting_key']; ?>" 
                                        name="setting_<?php echo $setting['setting_key']; ?>"
                                    >
                                        <option value="tls" <?php echo $setting['setting_value'] == 'tls' ? 'selected' : ''; ?>>TLS</option>
                                        <option value="ssl" <?php echo $setting['setting_value'] == 'ssl' ? 'selected' : ''; ?>>SSL</option>
                                    </select>
                                <?php elseif ($setting['setting_key'] === 'smtp_password'): ?>
                                    <input 
                                        type="password" 
                                        id="setting_<?php echo $setting['setting_key']; ?>" 
                                        name="setting_<?php echo $setting['setting_key']; ?>" 
                                        value="<?php echo htmlspecialchars($setting['setting_value']); ?>"
                                        placeholder="SMTP şifresi (App Password)"
                                    >
                                <?php else: ?>
                                    <input 
                                        type="text" 
                                        id="setting_<?php echo $setting['setting_key']; ?>" 
                                        name="setting_<?php echo $setting['setting_key']; ?>" 
                                        value="<?php echo htmlspecialchars($setting['setting_value']); ?>"
                                    >
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <div class="section-footer">
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle"></i>
                                <strong>Gmail için:</strong> 2FA aktif olan hesaplarda App Password kullanın. 
                                <a href="https://support.google.com/accounts/answer/185833" target="_blank">App Password nasıl oluşturulur?</a>
                            </div>
                            
                            <div class="smtp-test-section">
                                <button type="button" id="testSmtpBtn" class="btn btn-outline">
                                    <i class="fas fa-plug"></i> SMTP Bağlantısını Test Et
                                </button>
                                <div id="smtpTestResult" class="test-result" style="display: none;"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Limitler -->
                    <div class="admin-section">
                        <div class="section-header">
                            <h2><i class="fas fa-chart-line"></i> Limitler</h2>
                        </div>
                        
                        <div class="settings-grid">
                            <?php 
                            $limitSettings = $groupedSettings['limitler'] ?? [];
                            foreach ($limitSettings as $setting): 
                            ?>
                            <div class="setting-item">
                                <label for="setting_<?php echo $setting['setting_key']; ?>">
                                    <?php echo htmlspecialchars($setting['description']); ?>
                                </label>
                                <input 
                                    type="number" 
                                    id="setting_<?php echo $setting['setting_key']; ?>" 
                                    name="setting_<?php echo $setting['setting_key']; ?>" 
                                    value="<?php echo htmlspecialchars($setting['setting_value']); ?>"
                                    min="1"
                                >
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Kaydet Butonu -->
                    <div class="form-actions">
                        <button type="submit" name="submit" class="btn btn-primary btn-lg">
                            <i class="fas fa-save"></i> Ayarları Kaydet
                        </button>
                    </div>
                </form>
            </div>
        </main>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="assets/js/admin.js"></script>
    <script>
    $(document).ready(function() {
        $('#testSmtpBtn').click(function() {
            var $btn = $(this);
            var $result = $('#smtpTestResult');
            
            $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Test ediliyor...');
            $result.hide();
            
            $.ajax({
                url: 'ajax/test_smtp.php',
                method: 'POST',
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        $result.removeClass('alert-error').addClass('alert alert-success').html(
                            '<i class="fas fa-check-circle"></i> ' + response.message
                        ).show();
                    } else {
                        $result.removeClass('alert-success').addClass('alert alert-error').html(
                            '<i class="fas fa-exclamation-circle"></i> ' + response.message
                        ).show();
                    }
                },
                error: function() {
                    $result.removeClass('alert-success').addClass('alert alert-error').html(
                        '<i class="fas fa-exclamation-circle"></i> Test sırasında bir hata oluştu.'
                    ).show();
                },
                complete: function() {
                    $btn.prop('disabled', false).html('<i class="fas fa-plug"></i> SMTP Bağlantısını Test Et');
                }
            });
        });
    });
    </script>
</body>
</html>