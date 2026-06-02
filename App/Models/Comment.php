<?php
namespace App\Models;

use App\Core\Database;

class Comment {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    public function getByProject(int $projectId): array {
        $stmt = $this->db->prepare(
            "SELECT c.*, u.name as authorName 
             FROM comments c JOIN users u ON c.userId = u.id
             WHERE c.projectId = ? ORDER BY c.created_at ASC"
        );
        $stmt->execute([$projectId]);
        return $stmt->fetchAll();
    }

    public function add(array $data): int|false {
        $stmt = $this->db->prepare(
            "INSERT INTO comments (projectId, taskId, userId, body) VALUES (?,?,?,?)"
        );
        $stmt->execute([
            $data['projectId'] ?? null,
            $data['taskId'] ?? null,
            $data['userId'],
            $data['body']
        ]);
        return $this->db->lastInsertId();
    }

    public function delete(int $id): bool {
        $stmt = $this->db->prepare("DELETE FROM comments WHERE id=?");
        return $stmt->execute([$id]);
    }
}
