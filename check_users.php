<?php
require_once 'App/Core/Database.php';

$db = \App\Core\Database::getInstance()->getConnection();
$stmt = $db->query("SELECT id, name, email, role FROM users LIMIT 10");
$users = $stmt->fetchAll();

foreach ($users as $user) {
    echo "{$user['id']} | {$user['name']} | {$user['email']} | {$user['role']}\n";
}
