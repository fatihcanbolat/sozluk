<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/SiteSettings.php';
require_once __DIR__ . '/../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

class Email {
    private $db;
    
    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }
    
    public function sendVerificationEmail($email, $username, $token) {
        $siteSettings = new SiteSettings();
        $siteName = $siteSettings->getSetting('site_name', 'Ofis Sözlük');
        
        $verificationLink = SITE_URL . "/verify_email.php?token=" . $token;
        
        $subject = "Email Doğrulama - " . $siteName;
        
        // HTML formatında email içeriği
        $body = "<!DOCTYPE html>
<html>
<head>
    <meta charset='UTF-8'>
    <title>Email Doğrulama</title>
</head>
<body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333;'>
    <div style='max-width: 600px; margin: 0 auto; padding: 20px;'>
        <h2 style='color: #2c3e50;'>Merhaba " . htmlspecialchars($username) . ",</h2>
        
        <p>" . $siteName . " platformuna hoş geldiniz! Hesabınızı aktifleştirmek için email adresinizi doğrulamanız gerekiyor.</p>
        
        <div style='text-align: center; margin: 30px 0;'>
            <a href='" . $verificationLink . "' 
               style='background-color: #3498db; color: white; padding: 15px 30px; text-decoration: none; border-radius: 5px; display: inline-block; font-weight: bold;'>
                📧 Email Adresimi Doğrula
            </a>
        </div>
        
        <p>Veya aşağıdaki linki tarayıcınıza kopyalayın:</p>
        <p style='background-color: #f8f9fa; padding: 10px; border-radius: 3px; word-break: break-all;'>
            <a href='" . $verificationLink . "'>" . $verificationLink . "</a>
        </p>
        
        <div style='background-color: #fff3cd; border: 1px solid #ffeaa7; padding: 15px; border-radius: 5px; margin: 20px 0;'>
            <strong>⚠️ Önemli:</strong> Bu link 24 saat geçerlidir. Süre dolduktan sonra yeni bir doğrulama linki talep etmeniz gerekecektir.
        </div>
        
        <p>Bu işlemi siz yapmadıysanız, bu emaili görmezden gelebilirsiniz.</p>
        
        <hr style='border: none; border-top: 1px solid #eee; margin: 30px 0;'>
        <p style='color: #7f8c8d; font-size: 0.9em;'>
            " . $siteName . " Ekibi<br>
            <a href='" . SITE_URL . "'>" . SITE_URL . "</a>
        </p>
    </div>
</body>
</html>";
        
        return $this->sendEmail($email, $subject, $body);
    }
    
    public function sendApprovalEmail($email, $username) {
        $siteSettings = new SiteSettings();
        $siteName = $siteSettings->getSetting('site_name', 'Ofis Sözlük');
        
        $subject = "Hesabınız Onaylandı - " . $siteName;
        $body = "Merhaba " . $username . ",\n\n";
        $body .= "Hesabınız başarıyla onaylandı! Artık siteyi tam olarak kullanabilirsiniz.\n\n";
        $body .= $siteName . " Ekibi";
        
        return $this->sendEmail($email, $subject, $body);
    }
    
    public function sendRejectionEmail($email, $username) {
        $siteSettings = new SiteSettings();
        $siteName = $siteSettings->getSetting('site_name', 'Ofis Sözlük');
        
        $subject = "Hesap Onayı Reddedildi - " . $siteName;
        $body = "Merhaba " . $username . ",\n\n";
        $body .= "Maalesef hesabınız onaylanmadı. Lütfen daha sonra tekrar deneyin.\n\n";
        $body .= $siteName . " Ekibi";
        
        return $this->sendEmail($email, $subject, $body);
    }
    
    private function sendEmail($to, $subject, $body) {
        try {
            $mail = new PHPMailer(true);
            
            // SMTP ayarlarını veritabanından al
            $siteSettings = new SiteSettings();
            $smtpHost = $siteSettings->getSetting('smtp_host', 'smtp.gmail.com');
            $smtpPort = (int)$siteSettings->getSetting('smtp_port', '587');
            $smtpUsername = $siteSettings->getSetting('smtp_username', '');
            $smtpPassword = $siteSettings->getSetting('smtp_password', '');
            $smtpEncryption = $siteSettings->getSetting('smtp_encryption', 'tls');
            $fromEmail = $siteSettings->getSetting('smtp_from_email', 'noreply@' . $_SERVER['HTTP_HOST']);
            $fromName = $siteSettings->getSetting('smtp_from_name', SITE_NAME);
            
            // SMTP ayarları
            $mail->isSMTP();
            $mail->Host = $smtpHost;
            $mail->SMTPAuth = true;
            $mail->Username = $smtpUsername;
            $mail->Password = $smtpPassword;
            $mail->SMTPSecure = ($smtpEncryption === 'ssl') ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = $smtpPort;
            $mail->CharSet = 'UTF-8';
            
            // Debug modunu kapat (production için)
            $mail->SMTPDebug = 0;
            
            // Gönderen bilgileri
            $mail->setFrom($fromEmail, $fromName);
            $mail->addReplyTo($fromEmail, $fromName);
            
            // Alıcı
            $mail->addAddress($to);
            
            // İçerik
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $body;
            
            // Mail gönder
            $mail->send();
            return true;
            
        } catch (Exception $e) {
            // Hata durumunda log'a yaz
            $errorLog = __DIR__ . '/../logs/email_error.log';
            $logDir = dirname($errorLog);
            
            if (!is_dir($logDir)) {
                mkdir($logDir, 0755, true);
            }
            
            $errorEntry = date('Y-m-d H:i:s') . " - ERROR: " . $mail->ErrorInfo . "\n";
            $errorEntry .= "TO: $to\n";
            $errorEntry .= "SUBJECT: $subject\n";
            $errorEntry .= str_repeat('-', 50) . "\n";
            
            file_put_contents($errorLog, $errorEntry, FILE_APPEND | LOCK_EX);
            
            // Hata log'a yazıldı, kullanıcıya gösterme (production için)
            
            return false;
        }
    }
    
    public function generateVerificationToken() {
        return bin2hex(random_bytes(32));
    }
    
    public function verifyToken($token) {
        try {
            $stmt = $this->db->prepare("SELECT id, username, email FROM users WHERE email_verification_token = ? AND email_verified = 0");
            $stmt->execute([$token]);
            return $stmt->fetch();
        } catch(PDOException $e) {
            return false;
        }
    }
    
    public function markEmailAsVerified($userId) {
        try {
            $stmt = $this->db->prepare("UPDATE users SET email_verified = 1, email_verification_token = NULL WHERE id = ?");
            $stmt->execute([$userId]);
            return true;
        } catch(PDOException $e) {
            return false;
        }
    }
    
    public function testSMTPConnection() {
        try {
            $mail = new PHPMailer(true);
            
            // SMTP ayarlarını veritabanından al
            $siteSettings = new SiteSettings();
            $smtpHost = $siteSettings->getSetting('smtp_host', 'smtp.gmail.com');
            $smtpPort = (int)$siteSettings->getSetting('smtp_port', '587');
            $smtpUsername = $siteSettings->getSetting('smtp_username', '');
            $smtpPassword = $siteSettings->getSetting('smtp_password', '');
            $smtpEncryption = $siteSettings->getSetting('smtp_encryption', 'tls');
            
            // SMTP ayarları
            $mail->isSMTP();
            $mail->Host = $smtpHost;
            $mail->SMTPAuth = true;
            $mail->Username = $smtpUsername;
            $mail->Password = $smtpPassword;
            $mail->SMTPSecure = ($smtpEncryption === 'ssl') ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = $smtpPort;
            $mail->SMTPDebug = 0; // Debug'ı kapat
            $mail->Timeout = 10; // 10 saniye timeout
            
            // Bağlantıyı test et
            $mail->smtpConnect();
            $mail->smtpClose();
            
            return ['success' => true, 'message' => 'SMTP bağlantısı başarılı!'];
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'SMTP bağlantı hatası: ' . $e->getMessage()];
        }
    }
}
?>