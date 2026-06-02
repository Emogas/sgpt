<?php
/**
 * SGPT 2.0 - Verificação Automática de Prazos
 * Este script deve ser executado diariamente via Cron Job.
 * Exemplo: 0 8 * * * php c:\xampp\htdocs\sgpt3\scripts\check_deadlines.php
 *
 * CORREÇÃO: Autoloader registado para garantir que todas as classes da
 * aplicação (Notification, User, etc.) sejam carregadas automaticamente
 * quando invocadas pelo NotificationService, evitando Fatal Error em runtime.
 */

// Registar o autoloader dinâmico de classes da aplicação
spl_autoload_register(function ($class) {
    $prefix  = 'App\\';
    $baseDir = __DIR__ . '/../App/';
    if (strncmp($prefix, $class, strlen($prefix)) !== 0) {
        return;
    }
    $file = $baseDir . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (file_exists($file)) {
        require $file;
    }
});

use App\Core\Database;
use App\Services\NotificationService;

$db = Database::getInstance()->getConnection();

echo "--- SGPT Deadline Check: " . date('Y-m-d H:i:s') . " ---\n";

// 1. Projectos que vencem em 3 dias
$stmt = $db->prepare(
    "SELECT p.*, u.id as studentId
     FROM projects p 
     JOIN users u ON p.studentId = u.id
     WHERE p.endDate BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 3 DAY)
     AND p.status NOT IN ('Concluído', 'Arquivado')
     AND p.archived = 0"
);
$stmt->execute();
$nearProjects = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($nearProjects as $project) {
    NotificationService::dispatch(
        $project['studentId'],
        '⚠️ Prazo a Aproximar-se',
        "O seu projecto \"{$project['title']}\" expira em breve ({$project['endDate']}).",
        'warning'
    );
    echo "[INFO] Notificado estudante {$project['studentId']} sobre prazo próximo: {$project['title']}\n";
}

// 2. Projectos já atrasados
$stmt2 = $db->prepare(
    "SELECT p.*, u.id as studentId
     FROM projects p 
     JOIN users u ON p.studentId = u.id
     WHERE p.endDate < CURDATE() 
     AND p.status NOT IN ('Concluído', 'Arquivado')
     AND p.archived = 0"
);
$stmt2->execute();
$overdueProjects = $stmt2->fetchAll(PDO::FETCH_ASSOC);

foreach ($overdueProjects as $project) {
    // Notificar estudante
    NotificationService::dispatch(
        $project['studentId'],
        '🚨 Projecto em Atraso',
        "O projecto \"{$project['title']}\" está atrasado desde {$project['endDate']}.",
        'error'
    );
    
    // Notificar orientador
    if ($project['advisorId']) {
        NotificationService::dispatch(
            $project['advisorId'],
            '🚨 Orientando em Atraso',
            "O projecto \"{$project['title']}\" do seu orientando está atrasado.",
            'error'
        );
    }
    echo "[ALERTA] Projecto atrasado: {$project['title']} (Estudante: {$project['studentId']})\n";
}

echo "Verificação concluída. Encontrados " . count($nearProjects) . " próximos e " . count($overdueProjects) . " atrasados.\n";
