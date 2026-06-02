<?php

namespace App\Models;

use App\Core\Database;
use PDO;

class Classes {
    private $db;
    private $table = 'classes';

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    public function getAll() {
        $query = "SELECT c.*, co.name as courseName 
                  FROM {$this->table} c
                  LEFT JOIN courses co ON c.courseId = co.id";
        return $this->db->query($query)->fetchAll();
    }

    public function save($data) {
        if (isset($data['id']) && $data['id']) {
            $query = "UPDATE {$this->table} SET code = :code, courseId = :courseId, anoLectivo = :anoLectivo, turn = :turn, room = :room, status = :status WHERE id = :id";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':code', $data['code']);
            $stmt->bindParam(':courseId', $data['courseId']);
            $stmt->bindParam(':anoLectivo', $data['anoLectivo']);
            $stmt->bindParam(':turn', $data['turn']);
            $stmt->bindParam(':room', $data['room']);
            $stmt->bindParam(':status', $data['status']);
            $stmt->bindParam(':id', $data['id']);
            return $stmt->execute();
        } else {
            $query = "INSERT INTO {$this->table} (code, courseId, anoLectivo, turn, room, status) VALUES (:code, :courseId, :anoLectivo, :turn, :room, :status)";
            $stmt = $this->db->prepare($query);
            return $stmt->execute([
                'code' => $data['code'],
                'courseId' => $data['courseId'],
                'anoLectivo' => $data['anoLectivo'],
                'turn' => $data['turn'],
                'room' => $data['room'],
                'status' => $data['status']
            ]);
        }
    }
    public function delete($id) {
        $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }
}
