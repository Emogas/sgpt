<?php

namespace App\Models;

use App\Core\Database;
use PDO;

class Log {
    private $db;
    private $table = 'logs';

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    public function getAll() {
        $query = "SELECT l.*, u.name as userName, u.role as userRole FROM {$this->table} l LEFT JOIN users u ON l.userId = u.id ORDER BY l.date DESC LIMIT 500";
        return $this->db->query($query)->fetchAll();
    }

    public function add($userId, $action, $details) {
        $query = "INSERT INTO {$this->table} (userId, action, details) VALUES (:userId, :action, :details)";
        $stmt = $this->db->prepare($query);
        return $stmt->execute([
            'userId' => $userId,
            'action' => $action,
            'details' => $details
        ]);
    }
}
