<?php

namespace App\Models;

use App\Core\Database;
use PDO;

/**
 * Group - Modelo de Dados para Grupos de Projecto
 * ===================================================================
 * Gere a relação entre estudantes e projectos através de grupos.
 * Controla a inserção e remoção de membros e papéis (Líder, Programador, etc).
 */
class Group
{
    private $db;
    private $table = 'groups';

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    public function getAll()
    {
        $query = "SELECT g.*, p.title as projectTitle, c.name as courseName 
                  FROM {$this->table} g
                  LEFT JOIN projects p ON g.projectId = p.id
                  LEFT JOIN courses c ON g.courseId = c.id";
        return $this->db->query($query)->fetchAll();
    }

    public function findByName($name)
    {
        $query = "SELECT * FROM {$this->table} WHERE name = :name LIMIT 1";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':name', $name);
        $stmt->execute();
        return $stmt->fetch();
    }

    public function getMembers($groupId)
    {
        $query = "SELECT gm.*, u.name as studentName 
                  FROM group_members gm
                  JOIN users u ON gm.studentId = u.id
                  WHERE gm.groupId = :groupId";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':groupId', $groupId);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function save($data)
    {
        if (isset($data['id']) && $data['id']) {
            $query = "UPDATE {$this->table} SET name = :name, projectId = :projectId, courseId = :courseId, anoLectivo = :anoLectivo WHERE id = :id";
            $stmt = $this->db->prepare($query);
            $success = $stmt->execute([
                'name' => $data['name'],
                'projectId' => $data['projectId'],
                'courseId' => $data['courseId'],
                'anoLectivo' => $data['anoLectivo'] ?? null,
                'id' => $data['id']
            ]);
            return $success ? $data['id'] : false;
        } else {
            $query = "INSERT INTO {$this->table} (name, projectId, courseId, anoLectivo) VALUES (:name, :projectId, :courseId, :anoLectivo)";
            $stmt = $this->db->prepare($query);
            $stmt->execute([
                'name' => $data['name'],
                'projectId' => $data['projectId'],
                'courseId' => $data['courseId'],
                'anoLectivo' => $data['anoLectivo'] ?? null
            ]);
            return $this->db->lastInsertId();
        }
    }

    public function addMember($groupId, $studentId, $role)
    {
        $query = "INSERT INTO group_members (groupId, studentId, role) VALUES (:groupId, :studentId, :role)";
        $stmt = $this->db->prepare($query);
        return $stmt->execute([
            'groupId' => $groupId,
            'studentId' => $studentId,
            'role' => $role
        ]);
    }

    public function clearMembers($groupId)
    {
        $query = "DELETE FROM group_members WHERE groupId = :groupId";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':groupId', $groupId);
        return $stmt->execute();
    }

    public function delete($id)
    {
        $query = "DELETE FROM {$this->table} WHERE id = :id";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':id', $id);
        return $stmt->execute();
    }
}
