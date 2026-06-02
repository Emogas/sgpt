<?php

namespace App\Models;

use App\Core\Database;
use PDO;

class Course
{
    private $db;
    private $table = 'courses';

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    public function getAll()
    {
        $query = "SELECT * FROM {$this->table}";
        return $this->db->query($query)->fetchAll();
    }

    public function getById($id)
    {
        $query = "SELECT * FROM {$this->table} WHERE id = :id";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        return $stmt->fetch();
    }

    public function save($data)
    {
        if (isset($data['id']) && $data['id']) {
            $query = "UPDATE {$this->table} SET name = :name, area = :area, duration = :duration WHERE id = :id";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':name', $data['name']);
            $stmt->bindParam(':area', $data['area']);
            $stmt->bindParam(':duration', $data['duration']);
            $stmt->bindParam(':id', $data['id']);
            return $stmt->execute();
        } else {
            return $this->create([
                'name' => $data['name'],
                'area' => $data['area'],
                'duration' => $data['duration']
            ]);
        }
    }

    public function delete($id)
    {
        $query = "DELETE FROM {$this->table} WHERE id = :id";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':id', $id);
        return $stmt->execute();
    }

    public function create($data)
    {
        $query = "INSERT INTO {$this->table} (name, area, duration) VALUES (:name, :area, :duration)";
        $stmt = $this->db->prepare($query);
        return $stmt->execute([
            'name' => $data['name'],
            'area' => $data['area'],
            'duration' => $data['duration']
        ]);
    }
}
