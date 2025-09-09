<?php
require_once __DIR__ . '/../config/database.php';

class Topic {
    private $db;
    
    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }
    
    public function create($title, $categoryId, $userId) {
        // Aynı konu adı kontrolü
        if ($this->titleExists($title)) {
            return ['success' => false, 'message' => 'Bu konu adı zaten mevcut.', 'duplicate' => true];
        }
        
        $slug = generateSlug($title);
        
        // Aynı slug kontrolü
        if ($this->slugExists($slug)) {
            $slug = $slug . '-' . time();
        }
        
        try {
            $stmt = $this->db->prepare("INSERT INTO topics (title, slug, category_id, created_by) VALUES (?, ?, ?, ?)");
            $stmt->execute([$title, $slug, $categoryId, $userId]);
            
            return ['success' => true, 'id' => $this->db->lastInsertId(), 'slug' => $slug];
        } catch(PDOException $e) {
            return ['success' => false, 'message' => 'Konu oluşturulurken hata oluştu.'];
        }
    }
    
    public function getTopics($categoryId = null, $limit = 50, $offset = 0) {
        try {
            $sql = "SELECT t.*, c.name as category_name, u.username as created_by_username 
                    FROM topics t 
                    LEFT JOIN categories c ON t.category_id = c.id 
                    LEFT JOIN users u ON t.created_by = u.id 
                    WHERE t.is_deleted = 0";
            $params = [];
            
            if ($categoryId) {
                $sql .= " AND t.category_id = ?";
                $params[] = $categoryId;
            }
            
            $sql .= " ORDER BY t.updated_at DESC LIMIT ? OFFSET ?";
            $params[] = $limit;
            $params[] = $offset;
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            
            return $stmt->fetchAll();
        } catch(PDOException $e) {
            return [];
        }
    }
    
    public function getTopicBySlug($slug) {
        try {
            $stmt = $this->db->prepare("SELECT t.*, c.name as category_name, u.username as created_by_username 
                                       FROM topics t 
                                       LEFT JOIN categories c ON t.category_id = c.id 
                                       LEFT JOIN users u ON t.created_by = u.id 
                                       WHERE t.slug = ? AND t.is_deleted = 0");
            $stmt->execute([$slug]);
            return $stmt->fetch();
        } catch(PDOException $e) {
            return false;
        }
    }
    
    public function searchTopics($query, $limit = 20) {
        try {
            $stmt = $this->db->prepare("SELECT t.*, c.name as category_name, u.username as created_by_username 
                                       FROM topics t 
                                       LEFT JOIN categories c ON t.category_id = c.id 
                                       LEFT JOIN users u ON t.created_by = u.id 
                                       WHERE t.title LIKE ? AND t.is_deleted = 0
                                       ORDER BY t.entry_count DESC, t.updated_at DESC 
                                       LIMIT ?");
            $stmt->execute(['%' . $query . '%', $limit]);
            return $stmt->fetchAll();
        } catch(PDOException $e) {
            return [];
        }
    }
    
    public function updateEntryCount($topicId) {
        try {
            $stmt = $this->db->prepare("UPDATE topics SET entry_count = (SELECT COUNT(*) FROM entries WHERE topic_id = ? AND is_deleted = 0) WHERE id = ?");
            $stmt->execute([$topicId, $topicId]);
        } catch(PDOException $e) {
            // Hata durumunda sessizce devam et
        }
    }
    
    public function titleExists($title) {
        $stmt = $this->db->prepare("SELECT id, slug FROM topics WHERE title = ? AND is_deleted = 0");
        $stmt->execute([$title]);
        return $stmt->fetch();
    }
    
    public function getTopicByTitle($title) {
        $stmt = $this->db->prepare("SELECT t.*, c.name as category_name, u.username as created_by_username 
                                   FROM topics t 
                                   LEFT JOIN categories c ON t.category_id = c.id 
                                   LEFT JOIN users u ON t.created_by = u.id 
                                   WHERE t.title = ? AND t.is_deleted = 0");
        $stmt->execute([$title]);
        return $stmt->fetch();
    }
    
    public function getRandomTopic() {
        try {
            $stmt = $this->db->prepare("SELECT t.*, c.name as category_name, u.username as created_by_username 
                                       FROM topics t 
                                       LEFT JOIN categories c ON t.category_id = c.id 
                                       LEFT JOIN users u ON t.created_by = u.id 
                                       WHERE t.is_deleted = 0 AND t.entry_count > 0
                                       ORDER BY RAND() 
                                       LIMIT 1");
            $stmt->execute();
            return $stmt->fetch();
        } catch(PDOException $e) {
            return false;
        }
    }
    
    private function slugExists($slug) {
        $stmt = $this->db->prepare("SELECT id FROM topics WHERE slug = ?");
        $stmt->execute([$slug]);
        return $stmt->fetch() !== false;
    }
}
?>