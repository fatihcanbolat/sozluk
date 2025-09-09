<?php
require_once __DIR__ . '/../config/database.php';

class SiteSettings {
    private $db;
    
    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }
    
    public function getSetting($key, $default = null) {
        try {
            $stmt = $this->db->prepare("SELECT setting_value FROM site_settings WHERE setting_key = ?");
            $stmt->execute([$key]);
            $result = $stmt->fetch();
            
            return $result ? $result['setting_value'] : $default;
        } catch(PDOException $e) {
            return $default;
        }
    }
    
    public function setSetting($key, $value) {
        try {
            $stmt = $this->db->prepare("INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?) 
                                       ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
            $stmt->execute([$key, $value]);
            return true;
        } catch(PDOException $e) {
            return false;
        }
    }
    
    public function getAllSettings() {
        try {
            $stmt = $this->db->prepare("SELECT * FROM site_settings ORDER BY setting_key");
            $stmt->execute();
            return $stmt->fetchAll();
        } catch(PDOException $e) {
            return [];
        }
    }
    
    public function getSettingsByType($type) {
        try {
            $stmt = $this->db->prepare("SELECT * FROM site_settings WHERE setting_type = ? ORDER BY setting_key");
            $stmt->execute([$type]);
            return $stmt->fetchAll();
        } catch(PDOException $e) {
            return [];
        }
    }
    
    public function updateSettings($settings) {
        try {
            $this->db->beginTransaction();
            
            foreach ($settings as $key => $value) {
                $stmt = $this->db->prepare("UPDATE site_settings SET setting_value = ? WHERE setting_key = ?");
                $stmt->execute([$value, $key]);
            }
            
            $this->db->commit();
            return true;
        } catch(PDOException $e) {
            $this->db->rollBack();
            return false;
        }
    }
}
?>