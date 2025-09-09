<?php
// Veritabanı bağlantısını dahil et
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/../classes/SiteSettings.php';

// Site ayarlarını veritabanından çek
$siteSettings = new SiteSettings();

// Site ayarlarını tanımla (veritabanından gelen değerler varsayılan değerlerle birlikte)
define('SITE_NAME', $siteSettings->getSetting('site_name', 'Ekşi Sözlük'));
define('SITE_URL', $siteSettings->getSetting('site_url', 'http://localhost/fcan.tr'));
define('SITE_DESCRIPTION', $siteSettings->getSetting('site_slogan', 'Kullanıcıların konular hakkında entry yazabildiği platform'));
define('SITE_KEYWORDS', $siteSettings->getSetting('site_keywords', 'sözlük, entry, konu, tartışma, forum'));
define('SITE_LOGO', $siteSettings->getSetting('site_logo', ''));
define('SITE_FAVICON', $siteSettings->getSetting('site_favicon', ''));
define('DEVELOPMENT', $siteSettings->getSetting('development_mode', 'false') === 'true'); // Geliştirme ortamı için

// Kayıt ve doğrulama ayarları
define('REGISTRATION_APPROVAL', $siteSettings->getSetting('registration_approval', '1') === '1');
define('EMAIL_VERIFICATION', $siteSettings->getSetting('email_verification', '1') === '1');

// İçerik limitleri
define('MAX_ENTRY_LENGTH', (int)$siteSettings->getSetting('max_entry_length', '5000'));
define('MAX_TOPIC_TITLE_LENGTH', (int)$siteSettings->getSetting('max_topic_title_length', '255'));

// Session ayarları
session_start();

// Hata raporlama (geliştirme ortamı için)
if (DEVELOPMENT) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Timezone ayarı
date_default_timezone_set('Europe/Istanbul');

// Yardımcı fonksiyonlar
function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

function generateSlug($text) {
    $turkish = array('ç', 'ğ', 'ı', 'ö', 'ş', 'ü', 'Ç', 'Ğ', 'I', 'İ', 'Ö', 'Ş', 'Ü');
    $english = array('c', 'g', 'i', 'o', 's', 'u', 'c', 'g', 'i', 'i', 'o', 's', 'u');
    $text = str_replace($turkish, $english, $text);
    $text = strtolower($text);
    $text = preg_replace('/[^a-z0-9\s-]/', '', $text);
    $text = preg_replace('/[\s-]+/', '-', $text);
    return trim($text, '-');
}

function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function getCurrentUser() {
    if (isLoggedIn()) {
        return [
            'id' => $_SESSION['user_id'],
            'username' => $_SESSION['username'],
            'email' => $_SESSION['email'],
            'role' => $_SESSION['role'] ?? 'user',
            'is_approved' => $_SESSION['is_approved'] ?? false,
            'email_verified' => $_SESSION['email_verified'] ?? false
        ];
    }
    return null;
}

function redirect($url) {
    header("Location: " . $url);
    exit();
}

function formatDate($date) {
    $timestamp = strtotime($date);
    $now = time();
    $diff = $now - $timestamp;
    
    if ($diff < 60) {
        return 'Az önce';
    } elseif ($diff < 3600) {
        return floor($diff / 60) . ' dakika önce';
    } elseif ($diff < 86400) {
        return floor($diff / 3600) . ' saat önce';
    } elseif ($diff < 2592000) {
        return floor($diff / 86400) . ' gün önce';
    } else {
        return date('d.m.Y H:i', $timestamp);
    }
}
?>