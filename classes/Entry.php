<?php
require_once __DIR__ . '/../config/database.php';

class Entry {
    private $db;
    
    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }
    
    public function create($topicId, $userId, $content) {
        try {
            $stmt = $this->db->prepare("INSERT INTO entries (topic_id, user_id, content) VALUES (?, ?, ?)");
            $stmt->execute([$topicId, $userId, $content]);
            
            // Konunun entry sayısını güncelle
            $this->updateTopicEntryCount($topicId);
            
            return ['success' => true, 'id' => $this->db->lastInsertId()];
        } catch(PDOException $e) {
            return ['success' => false, 'message' => 'Entry oluşturulurken hata oluştu.'];
        }
    }
    
    public function getEntriesByTopic($topicId, $limit = 50, $offset = 0) {
        try {
            $stmt = $this->db->prepare("SELECT e.*, u.username 
                                       FROM entries e 
                                       LEFT JOIN users u ON e.user_id = u.id 
                                       WHERE e.topic_id = ? AND e.is_deleted = 0 
                                       ORDER BY e.created_at ASC 
                                       LIMIT ? OFFSET ?");
            $stmt->execute([$topicId, $limit, $offset]);
            return $stmt->fetchAll();
        } catch(PDOException $e) {
            return [];
        }
    }
    
    public function getEntryById($id) {
        try {
            $stmt = $this->db->prepare("SELECT e.*, u.username 
                                       FROM entries e 
                                       LEFT JOIN users u ON e.user_id = u.id 
                                       WHERE e.id = ? AND e.is_deleted = 0");
            $stmt->execute([$id]);
            return $stmt->fetch();
        } catch(PDOException $e) {
            return false;
        }
    }
    
    public function update($id, $content, $userId) {
        try {
            // Entry'nin var olup olmadığını ve yetki kontrolü
            $entry = $this->getEntryById($id);
            if (!$entry) {
                return ['success' => false, 'message' => 'Entry bulunamadı.'];
            }
            
            // Entry'yi güncelle
            $stmt = $this->db->prepare("UPDATE entries SET content = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$content, $id]);
            
            if ($stmt->rowCount() > 0) {
                return ['success' => true, 'message' => 'Entry güncellendi.'];
            } else {
                return ['success' => false, 'message' => 'Entry güncellenemedi.'];
            }
        } catch(PDOException $e) {
            return ['success' => false, 'message' => 'Entry güncellenirken hata oluştu.'];
        }
    }
    
    public function deleteEntry($id, $userId) {
        try {
            // Sadece entry sahibi silebilir
            $stmt = $this->db->prepare("UPDATE entries SET is_deleted = 1 WHERE id = ? AND user_id = ?");
            $stmt->execute([$id, $userId]);
            
            if ($stmt->rowCount() > 0) {
                return ['success' => true, 'message' => 'Entry silindi.'];
            } else {
                return ['success' => false, 'message' => 'Entry silinemedi veya yetkiniz yok.'];
            }
        } catch(PDOException $e) {
            return ['success' => false, 'message' => 'Entry silinirken hata oluştu.'];
        }
    }
    
    private function updateTopicEntryCount($topicId) {
        try {
            $stmt = $this->db->prepare("UPDATE topics SET entry_count = (SELECT COUNT(*) FROM entries WHERE topic_id = ? AND is_deleted = 0) WHERE id = ?");
            $stmt->execute([$topicId, $topicId]);
        } catch(PDOException $e) {
            // Hata durumunda sessizce devam et
        }
    }
}
?>