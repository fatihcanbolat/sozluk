<?php
require_once 'config/config.php';
require_once 'classes/Email.php';

$message = '';
$success = false;

if (isset($_GET['token'])) {
    $token = sanitize($_GET['token']);
    
    $email = new Email();
    $user = $email->verifyToken($token);
    
    if ($user) {
        if ($email->markEmailAsVerified($user['id'])) {
            $message = 'Email adresiniz başarıyla doğrulandı!';
            $success = true;
        } else {
            $message = 'Email doğrulama sırasında bir hata oluştu.';
        }
    } else {
        $message = 'Geçersiz veya süresi dolmuş doğrulama linki.';
    }
} else {
    $message = 'Geçersiz doğrulama linki.';
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Doğrulama - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/auth.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <div class="auth-container">
        <div class="auth-box">
            <div class="auth-header">
                <h1><a href="index.php"><?php echo SITE_NAME; ?></a></h1>
                <h2>Email Doğrulama</h2>
            </div>
            
            <div class="verification-result">
                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i>
                        <?php echo $message; ?>
                    </div>
                <?php else: ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i>
                        <?php echo $message; ?>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="auth-footer">
                <p><a href="index.php">← Ana sayfaya dön</a></p>
                <?php if (isLoggedIn()): ?>
                    <p><a href="profile.php">Hesabım</a></p>
                <?php else: ?>
                    <p><a href="login.php">Giriş yap</a></p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>