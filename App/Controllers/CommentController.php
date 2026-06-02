<?php

namespace App\Controllers;

use App\Middleware\AuthMiddleware;
use App\Models\Project;
use App\Policies\ProjectPolicy;

class CommentController
{
    public function __construct()
    {
        header('Content-Type: application/json');
        AuthMiddleware::check();
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            \App\Core\CSRF::verify();
        }
    }

    public function listComments() {
        $projectId = (int)($_GET['projectId'] ?? 0);
        echo json_encode((new \App\Models\Comment())->getByProject($projectId));
    }

    public function saveComment() {
        $data = json_decode(file_get_contents('php://input'), true);

        if (empty($data['projectId'])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'projectId é obrigatório']);
            return;
        }

        // Verificar se o utilizador tem acesso ao projeto (previne IDOR)
        $project = (new \App\Models\Project())->getById((int)$data['projectId']);
        if (!$project || !\App\Policies\ProjectPolicy::canView($_SESSION['user'], $project)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Sem permissão para comentar neste projeto']);
            return;
        }

        $data['userId'] = $_SESSION['user']['id'];
        echo json_encode(['success' => true, 'id' => (new \App\Models\Comment())->add($data)]);
    }

    public function deleteComment() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Método não permitido. Use POST.']);
            return;
        }

        $data = json_decode(file_get_contents('php://input'), true);
        $id = (int)($data['id'] ?? 0);

        if (!$id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'ID é obrigatório.']);
            return;
        }
        
        $db = \App\Core\Database::getInstance()->getConnection();
        $comment = $db->prepare("SELECT userId, projectId FROM comments WHERE id = ?");
        $comment->execute([$id]);
        $c = $comment->fetch();
        
        if (!$c) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Comentário não encontrado']);
            return;
        }
        
        $currentUser = $_SESSION['user'];
        if ($c['userId'] != $currentUser['id'] && $currentUser['role'] !== 'admin') {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Sem permissão']);
            return;
        }
        
        echo json_encode(['success' => (new \App\Models\Comment())->delete($id)]);
    }
}
