<?php
namespace App\Controllers;

use App\Middleware\AuthMiddleware;
use App\Models\Log;

class LogController
{
    public function __construct()
    {
        header('Content-Type: application/json');
        AuthMiddleware::check();
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            \App\Core\CSRF::verify();
        }
    }

    public function listLogs()
    {
        AuthMiddleware::requireRole('admin');
        $logModel = new Log();
        echo json_encode($logModel->getAll());
    }

    public function addLog()
    {
        $data = json_decode(file_get_contents('php://input'), true);
        
        $allowedActions = ['PAGE_VIEW', 'TASK_SAVE', 'PROJECT_EVALUATED', 'LOGIN', 'LOGOUT', 'LOGIN_FAILED', 'LOGIN_BLOCKED', 'USER_SAVE', 'USER_APPROVE', 'USER_DELETE', 'Update Settings', 'PROJECT_SAVE'];
        if (!in_array($data['action'] ?? '', $allowedActions)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Acção inválida']);
            return;
        }
        
        $logModel = new Log();
        echo json_encode(['success' => $logModel->add(
            $_SESSION['user']['id'], 
            $data['action'], 
            htmlspecialchars($data['details'] ?? '', ENT_QUOTES, 'UTF-8')
        )]);
    }
}
