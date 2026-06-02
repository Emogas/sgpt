<?php

namespace App\Controllers;

use App\Middleware\AuthMiddleware;
use App\Services\NotificationService;
use App\Policies\TaskPolicy;

class TaskController
{
    public function __construct()
    {
        header('Content-Type: application/json');
        AuthMiddleware::check();
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            \App\Core\CSRF::verify();
        }
    }

    public function getProjectTasks()
    {
        $id = (int)($_GET['id'] ?? $_GET['projectId'] ?? 0);
        if (!$id) {
            echo json_encode([]);
            return;
        }

        $projectModel = new \App\Models\Project();
        $project = $projectModel->getById($id);

        if (!$project || !\App\Policies\ProjectPolicy::canView($_SESSION['user'], $project)) {
            http_response_code(403);
            echo json_encode([]);
            return;
        }

        $taskModel = new \App\Models\Task();
        echo json_encode($taskModel->getByProject($id));
    }

    public function listAllTasks() {
        \App\Middleware\AuthMiddleware::requireRole('admin', 'professor');
        $db = \App\Core\Database::getInstance()->getConnection();
        $stmt = $db->query("SELECT t.*, u.name as assigneeName FROM tasks t LEFT JOIN users u ON t.assigneeId = u.id");
        echo json_encode($stmt->fetchAll());
    }

    public function listTasks() {
        $projectId = (int)($_GET['projectId'] ?? 0);
        if ($projectId) {
            $project = (new \App\Models\Project())->getById($projectId);
            if (!$project || !\App\Policies\ProjectPolicy::canView($_SESSION['user'], $project)) {
                http_response_code(403);
                echo json_encode([]);
                return;
            }
        }
        echo json_encode((new \App\Models\Task())->getByProject($projectId));
    }

    public function saveTask()
    {
        try {
            AuthMiddleware::requireRole('admin', 'professor', 'estudante');
            $data = json_decode(file_get_contents('php://input'), true);
            
            $validator = new \App\Core\Validator();
            $validator->required($data, ['projectId', 'title']);
            $validator->respond();
            
            if (!TaskPolicy::canManage($_SESSION['user'], $data['projectId'])) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Sem permissão para gerir tarefas neste projeto.']);
                return;
            }

            $taskModel = new \App\Models\Task();
            $id = $taskModel->save($data);
            
            if ($id) {
                $logModel = new \App\Models\Log();
                $logModel->add($_SESSION['user']['id'], 'TASK_SAVE', "Tarefa: {$data['title']} no Projeto ID: {$data['projectId']}");
                
                if (isset($data['assigneeId']) && $data['assigneeId'] != $_SESSION['user']['id']) {
                    NotificationService::notifyTask($data['assigneeId'], "Nova tarefa atribuída: " . $data['title'], 'Nova Tarefa', true);
                }
            }

            echo json_encode(['success' => (bool)$id, 'id' => $id]);
        } catch (\Exception $e) {
            error_log("Error saving task: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Erro interno ao salvar tarefa: ' . $e->getMessage()]);
        }
    }

    public function updateTaskStatus() {
        $data = json_decode(file_get_contents('php://input'), true);
        $taskId = $data['id'] ?? $data['taskId'] ?? 0;
        $status = $data['status'] ?? '';
        
        $taskModel = new \App\Models\Task();
        $task = $taskModel->getById($taskId);
        
        if (!$task || !TaskPolicy::canManage($_SESSION['user'], $task['projectId'])) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Sem permissão para atualizar esta tarefa.']);
            return;
        }
        
        echo json_encode(['success' => $taskModel->updateStatus($taskId, $status)]);
    }

    public function deleteTask() {
        // CORREÇÃO [04]: A remoção de tarefas deve usar POST (e não GET),
        // para que a verificação CSRF do construtor seja aplicada.
        // Ler o ID do corpo JSON evita ataques de CSRF por link ou imagem.
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Método não permitido. Use POST.']);
            return;
        }

        $data = json_decode(file_get_contents('php://input'), true);
        $id   = (int)($data['id'] ?? 0);

        if (!$id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'ID da tarefa é obrigatório.']);
            return;
        }

        $taskModel = new \App\Models\Task();
        $task = $taskModel->getById($id);

        if (!$task) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Tarefa não encontrada']);
            return;
        }

        if (!TaskPolicy::canManage($_SESSION['user'], $task['projectId'])) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Sem permissão para eliminar esta tarefa.']);
            return;
        }

        echo json_encode(['success' => $taskModel->delete($id)]);
    }

    public function getKanban() {
        $projectId = (int)($_GET['projectId'] ?? 0);
        if ($projectId) {
            $project = (new \App\Models\Project())->getById($projectId);
            if (!$project || !\App\Policies\ProjectPolicy::canView($_SESSION['user'], $project)) {
                http_response_code(403);
                echo json_encode(['todo' => [], 'doing' => [], 'done' => []]);
                return;
            }
        }
        echo json_encode((new \App\Models\Task())->getKanbanBoard($projectId));
    }

    public function getTaskHistory() {
        $taskId = (int)($_GET['taskId'] ?? 0);
        if (!$taskId) {
            echo json_encode([]);
            return;
        }
        
        $taskModel = new \App\Models\Task();
        $task = $taskModel->getById($taskId);
        
        if (!$task || !TaskPolicy::canManage($_SESSION['user'], $task['projectId'])) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Sem permissão para ver o histórico desta tarefa.']);
            return;
        }

        echo json_encode($taskModel->getHistory($taskId));
    }
}
