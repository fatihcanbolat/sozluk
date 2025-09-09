<?php
require_once __DIR__ . '/../config/config.php';

class Auth {
    
    public static function isLoggedIn() {
        return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
    }
    
    public static function getCurrentUser() {
        if (self::isLoggedIn()) {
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
    
    public static function hasRole($role) {
        $user = self::getCurrentUser();
        if (!$user) return false;
        
        $roles = ['user' => 1, 'moderator' => 2, 'admin' => 3];
        $userRoleLevel = $roles[$user['role']] ?? 0;
        $requiredRoleLevel = $roles[$role] ?? 0;
        
        return $userRoleLevel >= $requiredRoleLevel;
    }
    
    public static function isAdmin() {
        return self::hasRole('admin');
    }
    
    public static function isModerator() {
        return self::hasRole('moderator');
    }
    
    public static function isApproved() {
        $user = self::getCurrentUser();
        return $user && $user['is_approved'];
    }
    
    public static function isEmailVerified() {
        $user = self::getCurrentUser();
        return $user && $user['email_verified'];
    }
    
    public static function canCreateTopic() {
        return self::isLoggedIn() && self::isApproved();
    }
    
    public static function canCreateEntry() {
        return self::isLoggedIn() && self::isApproved();
    }
    
    public static function canEditEntry($entryUserId) {
        $user = self::getCurrentUser();
        if (!$user) return false;
        
        // Kendi entry'sini düzenleyebilir veya moderatör/admin olabilir
        return $user['id'] == $entryUserId || self::isModerator();
    }
    
    public static function canDeleteEntry($entryUserId) {
        $user = self::getCurrentUser();
        if (!$user) return false;
        
        // Kendi entry'sini silebilir veya moderatör/admin olabilir
        return $user['id'] == $entryUserId || self::isModerator();
    }
    
    public static function canManageUsers() {
        return self::isModerator();
    }
    
    public static function canManageCategories() {
        return self::isAdmin();
    }
    
    public static function canManageSettings() {
        return self::isAdmin();
    }
    
    public static function requireLogin() {
        if (!self::isLoggedIn()) {
            redirect('login.php');
        }
    }
    
    public static function requireApproved() {
        self::requireLogin();
        if (!self::isApproved()) {
            $_SESSION['error'] = 'Hesabınız henüz onaylanmamış. Lütfen admin onayını bekleyin.';
            redirect('index.php');
        }
    }
    
    public static function requireEmailVerified() {
        self::requireLogin();
        if (!self::isEmailVerified()) {
            $_SESSION['error'] = 'Email adresinizi doğrulamanız gerekiyor.';
            redirect('index.php');
        }
    }
    
    public static function requireRole($role) {
        self::requireLogin();
        if (!self::hasRole($role)) {
            $_SESSION['error'] = 'Bu işlem için yetkiniz bulunmuyor.';
            redirect('index.php');
        }
    }
    
    public static function requireAdmin() {
        self::requireLogin();
        if (!self::hasRole('admin')) {
            $_SESSION['error'] = 'Bu işlem için admin yetkisi gerekiyor.';
            redirect('index.php');
        }
    }
    
    public static function requireModerator() {
        self::requireLogin();
        if (!self::hasRole('moderator')) {
            $_SESSION['error'] = 'Bu işlem için moderatör yetkisi gerekiyor.';
            redirect('index.php');
        }
    }
    
    public static function setUserSession($user) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['is_approved'] = $user['is_approved'];
        $_SESSION['email_verified'] = $user['email_verified'];
    }
    
    public static function clearSession() {
        session_destroy();
    }
}
?>