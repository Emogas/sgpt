<?php
require_once __DIR__ . '/App/Core/Database.php';
use App\Core\Database;

try {
    $db = Database::getInstance()->getConnection();
    
    // Adicionar colunas status e visibility
    $db->exec("ALTER TABLE library ADD COLUMN status ENUM('Pendente', 'Aprovado', 'Rejeitado', 'Arquivado') DEFAULT 'Pendente'");
    echo "Column 'status' added.\n";
    
    $db->exec("ALTER TABLE library ADD COLUMN visibility ENUM('group', 'advisor', 'public') DEFAULT 'public'");
    echo "Column 'visibility' added.\n";
    
    // Update existing records to 'Aprovado' so they don't disappear
    $db->exec("UPDATE library SET status = 'Aprovado', visibility = 'public'");
    echo "Existing records updated.\n";
    
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
