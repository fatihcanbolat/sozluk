<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/SiteSettings.php';
require_once __DIR__ . '/Email.php';

class User {
    private $db;
    
    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }
    
    public function register($username, $email, $password) {
        // Kullanıcı adı ve email kontrolü
        if ($this->usernameExists($username)) {
            return ['success' => false, 'message' => 'Bu kullanıcı adı zaten kullanılıyor.'];
        }
        
        if ($this->emailExists($email)) {
            return ['success' => false, 'message' => 'Bu email adresi zaten kayıtlı.'];
        }
        
        // Şifreyi hashle
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        // Site ayarlarını kontrol et
        $siteSettings = new SiteSettings();
        $requireApproval = $siteSettings->getSetting('registration_approval', '1') == '1';
        
        try {
            $stmt = $this->db->prepare("INSERT INTO users (username, email, password, email_verified, is_approved) VALUES (?, ?, ?, 1, ?)");
            $isApproved = !$requireApproval; // Eğer onay gerekmiyorsa direkt onaylı
            $stmt->execute([$username, $email, $hashedPassword, $isApproved]);
            
            $userId = $this->db->lastInsertId();
            
            $message = 'Kayıt başarılı!';
            if ($requireApproval) {
                $message .= ' Hesabınız admin onayı bekliyor.';
            }
            
            return ['success' => true, 'message' => $message, 'user_id' => $userId];
        } catch(PDOException $e) {
            return ['success' => false, 'message' => 'Kayıt sırasında hata oluştu.'];
        }
    }
    
    public function login($username, $password) {
        try {
            $stmt = $this->db->prepare("SELECT id, username, email, password, role, is_approved, email_verified FROM users WHERE (username = ? OR email = ?) AND is_active = 1");
            $stmt->execute([$username, $username]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['is_approved'] = $user['is_approved'];
                $_SESSION['email_verified'] = $user['email_verified'];
                
                // Son giriş zamanını güncelle
                $this->updateLastLogin($user['id']);
                
                return ['success' => true, 'message' => 'Giriş başarılı!'];
            } else {
                return ['success' => false, 'message' => 'Kullanıcı adı/email veya şifre hatalı.'];
            }
        } catch(PDOException $e) {
            return ['success' => false, 'message' => 'Giriş sırasında hata oluştu.'];
        }
    }
    
    public function logout() {
        session_destroy();
        return ['success' => true, 'message' => 'Çıkış yapıldı.'];
    }
    
    private function usernameExists($username) {
        $stmt = $this->db->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$username]);
        return $stmt->fetch() !== false;
    }
    
    private function emailExists($email) {
        $stmt = $this->db->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        return $stmt->fetch() !== false;
    }
    
    public function getUserById($id) {
        try {
            $stmt = $this->db->prepare("SELECT id, username, email, role, is_approved, email_verified, profile_image, bio, created_at, last_login FROM users WHERE id = ? AND is_active = 1");
            $stmt->execute([$id]);
            return $stmt->fetch();
        } catch(PDOException $e) {
            return false;
        }
    }
    
    public function getAllUsers($limit = 50, $offset = 0) {
        try {
            $stmt = $this->db->prepare("SELECT id, username, email, role, is_approved, email_verified, created_at, last_login FROM users WHERE is_active = 1 ORDER BY created_at DESC LIMIT ? OFFSET ?");
            $stmt->execute([$limit, $offset]);
            return $stmt->fetchAll();
        } catch(PDOException $e) {
            return [];
        }
    }
    
    public function getPendingUsers() {
        try {
            $stmt = $this->db->prepare("SELECT id, username, email, created_at FROM users WHERE is_approved = 0 AND is_active = 1 ORDER BY created_at ASC");
            $stmt->execute();
            return $stmt->fetchAll();
        } catch(PDOException $e) {
            return [];
        }
    }
    
    public function approveUser($userId) {
        try {
            $stmt = $this->db->prepare("UPDATE users SET is_approved = 1 WHERE id = ?");
            $stmt->execute([$userId]);
            
            if ($stmt->rowCount() > 0) {
                // Onay emaili gönder
                $user = $this->getUserById($userId);
                if ($user) {
                    $email = new Email();
                    $email->sendApprovalEmail($user['email'], $user['username']);
                }
                return ['success' => true, 'message' => 'Kullanıcı onaylandı.'];
            } else {
                return ['success' => false, 'message' => 'Kullanıcı bulunamadı.'];
            }
        } catch(PDOException $e) {
            return ['success' => false, 'message' => 'Onay sırasında hata oluştu.'];
        }
    }
    
    public function rejectUser($userId) {
        try {
            $user = $this->getUserById($userId);
            if ($user) {
                $email = new Email();
                $email->sendRejectionEmail($user['email'], $user['username']);
            }
            
            $stmt = $this->db->prepare("UPDATE users SET is_active = 0 WHERE id = ?");
            $stmt->execute([$userId]);
            
            return ['success' => true, 'message' => 'Kullanıcı reddedildi.'];
        } catch(PDOException $e) {
            return ['success' => false, 'message' => 'Reddetme sırasında hata oluştu.'];
        }
    }
    
    public function updateUserRole($userId, $role) {
        try {
            $stmt = $this->db->prepare("UPDATE users SET role = ? WHERE id = ?");
            $stmt->execute([$role, $userId]);
            
            if ($stmt->rowCount() > 0) {
                return ['success' => true, 'message' => 'Kullanıcı rolü güncellendi.'];
            } else {
                return ['success' => false, 'message' => 'Kullanıcı bulunamadı.'];
            }
        } catch(PDOException $e) {
            return ['success' => false, 'message' => 'Rol güncelleme sırasında hata oluştu.'];
        }
    }
    
    public function updateProfile($userId, $data) {
        try {
            $allowedFields = ['profile_image', 'bio'];
            $updateFields = [];
            $values = [];
            
            foreach ($data as $field => $value) {
                if (in_array($field, $allowedFields)) {
                    $updateFields[] = "$field = ?";
                    $values[] = $value;
                }
            }
            
            if (empty($updateFields)) {
                return ['success' => false, 'message' => 'Güncellenecek alan bulunamadı.'];
            }
            
            $values[] = $userId;
            $sql = "UPDATE users SET " . implode(', ', $updateFields) . " WHERE id = ?";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute($values);
            
            return ['success' => true, 'message' => 'Profil güncellendi.'];
        } catch(PDOException $e) {
            return ['success' => false, 'message' => 'Profil güncelleme sırasında hata oluştu.'];
        }
    }
    
    public function changePassword($userId, $currentPassword, $newPassword) {
        try {
            // Mevcut şifreyi kontrol et
            $stmt = $this->db->prepare("SELECT password FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            $user = $stmt->fetch();
            
            if (!$user || !password_verify($currentPassword, $user['password'])) {
                return ['success' => false, 'message' => 'Mevcut şifre hatalı.'];
            }
            
            // Yeni şifreyi hashle ve güncelle
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $this->db->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([$hashedPassword, $userId]);
            
            return ['success' => true, 'message' => 'Şifre başarıyla değiştirildi.'];
        } catch(PDOException $e) {
            return ['success' => false, 'message' => 'Şifre değiştirme sırasında hata oluştu.'];
        }
    }
    
    public function updateLastLogin($userId) {
        try {
            $stmt = $this->db->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
            $stmt->execute([$userId]);
        } catch(PDOException $e) {
            // Hata durumunda sessizce devam et
        }
    }
}
?>