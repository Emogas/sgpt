<?php

namespace App\Models;

use App\Core\Database;
use PDO;

class Notification {
    public $db;
    private $table = 'notifications';

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    public function getByUser($userId, $type = null) {
        $query = "SELECT * FROM {$this->table} WHERE userId = :userId";
        if ($type && $type !== 'all') {
            $query .= " AND type = :type";
        }
        $query .= " ORDER BY date DESC LIMIT 50";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':userId', $userId);
        if ($type && $type !== 'all') {
            $stmt->bindParam(':type', $type);
        }
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function save($data) {
        if (isset($data['id'])) {
            $fields = [];
            $params = ['id' => $data['id']];
            if (isset($data['userId'])) {
                $fields[] = "userId = :userId";
                $params['userId'] = $data['userId'];
            }
            if (isset($data['title'])) {
                $fields[] = "title = :title";
                $params['title'] = $data['title'];
            }
            if (isset($data['message'])) {
                $fields[] = "message = :message";
                $params['message'] = $data['message'];
            }
            if (isset($data['type'])) {
                $fields[] = "type = :type";
                $params['type'] = $data['type'];
            }
            if (isset($data['is_read']) || isset($data['read'])) {
                $fields[] = "is_read = :is_read";
                $params['is_read'] = isset($data['read']) ? (int)$data['read'] : (int)$data['is_read'];
            }

            if (empty($fields)) return true;

            $query = "UPDATE {$this->table} SET " . implode(', ', $fields) . " WHERE id = :id";
            $stmt = $this->db->prepare($query);
            return $stmt->execute($params);
        } else {
            $query = "INSERT INTO {$this->table} (userId, title, message, type, is_read) VALUES (:userId, :title, :message, :type, :is_read)";
            $stmt = $this->db->prepare($query);
            $is_read = isset($data['read']) ? (int)$data['read'] : (isset($data['is_read']) ? (int)$data['is_read'] : 0);
            return $stmt->execute([
                'userId' => $data['userId'],
                'title' => $data['title'],
                'message' => $data['message'],
                'type' => $data['type'] ?? 'info',
                'is_read' => $is_read
            ]);
        }
    }

    public function markAllRead($userId) {
        $query = "UPDATE {$this->table} SET is_read = 1 WHERE userId = :userId";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':userId', $userId);
        return $stmt->execute();
    }

    public function markRead($id) {
        $query = "UPDATE {$this->table} SET is_read = 1 WHERE id = :id";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':id', $id);
        return $stmt->execute();
    }

    public function getById(int $id): ?array {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        $result = $stmt->fetch(\PDO::FETCH_ASSOC);
        return $result ?: null;
    }

    public function pruneRead(int $daysOld = 30): int {
        $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE is_read = 1 AND date < DATE_SUB(NOW(), INTERVAL :days DAY)");
        $stmt->execute(['days' => $daysOld]);
        return $stmt->rowCount();
    }

    public function pruneOld(int $daysOld = 90): int {
        $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE date < DATE_SUB(NOW(), INTERVAL :days DAY)");
        $stmt->execute(['days' => $daysOld]);
        return $stmt->rowCount();
    }
}
