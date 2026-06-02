<?php
namespace App\Controllers;

use App\Middleware\AuthMiddleware;
use App\Services\ReportService;

class ReportController
{
    public function __construct()
    {
        AuthMiddleware::check();
    }

    public function generateProjectReport()
    {
        $id = (int)($_GET['id'] ?? 0);
        if (!$id) {
            http_response_code(400);
            die('ID do projeto inválido.');
        }

        $projectModel = new \App\Models\Project();
        $project = $projectModel->getById($id);

        if (!$project || !\App\Policies\ProjectPolicy::canView($_SESSION['user'], $project)) {
            http_response_code(403);
            die('Acesso negado.');
        }

        ReportService::generateProjectPDF($id);
    }
}
