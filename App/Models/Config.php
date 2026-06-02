<?php

namespace App\Models;

use App\Core\Database;
use PDO;

class Config
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    public function get($key, $default = null)
    {
        $stmt = $this->db->prepare("SELECT setting_value FROM settings WHERE setting_key = :key");
        $stmt->execute(['key' => $key]);
        $result = $stmt->fetch();

        return $result ? $result['setting_value'] : $default;
    }

    public function getAll()
    {
        $stmt = $this->db->query("SELECT setting_key, setting_value FROM settings");
        $results = $stmt->fetchAll();

        $configs = [];
        foreach ($results as $row) {
            $configs[$row['setting_key']] = $row['setting_value'];
        }
        return $configs;
    }

    public function set($key, $value)
    {
        $stmt = $this->db->prepare("INSERT INTO settings (setting_key, setting_value) 
                                    VALUES (:key, :value) 
                                    ON DUPLICATE KEY UPDATE setting_value = :value");
        return $stmt->execute([
            'key' => $key,
            'value' => $value
        ]);
    }

    public function saveAll($data)
    {
        $success = true;
        foreach ($data as $key => $value) {
            if (!$this->set($key, $value)) {
                $success = false;
            }
        }
        return $success;
    }
}
