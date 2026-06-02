<?php
namespace App\Controllers;

use App\Middleware\AuthMiddleware;
use App\Models\Config;
use App\Models\Log;

class ConfigController
{
    public function __construct()
    {
        header('Content-Type: application/json');
        AuthMiddleware::check();
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            \App\Core\CSRF::verify();
        }
    }

    public function saveSettings()
    {
        AuthMiddleware::requireRole('admin');
        $data = json_decode(file_get_contents('php://input'), true);
        if (!$data) {
            echo json_encode(['success' => false, 'message' => 'Sem dados']);
            return;
        }

        $configModel = new Config();
        $success = $configModel->saveAll($data);

        if ($success) {
            $logModel = new Log();
            $logModel->add($_SESSION['user']['id'], 'Update Settings', 'Global system settings updated');
        }

        echo json_encode(['success' => $success]);
    }
}
