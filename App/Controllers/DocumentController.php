<?php

namespace App\Controllers;

use App\Middleware\AuthMiddleware;

class DocumentController
{
    public function __construct()
    {
        header('Content-Type: application/json');
        AuthMiddleware::check();
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            \App\Core\CSRF::verify();
        }
    }

    public function uploadDocument() {
        if (!isset($_FILES['file']) || !isset($_POST['projectId'])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Dados inválidos']);
            return;
        }

        $projectId = (int)$_POST['projectId'];
        $userId = $_SESSION['user']['id'];

        $projectModel = new \App\Models\Project();
        $project = $projectModel->getById($projectId);
        if (!$project || !\App\Policies\ProjectPolicy::canEdit($_SESSION['user'], $project)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Sem permissão para enviar documentos para este projeto.']);
            return;
        }
        
        $docModel = new \App\Models\Document();
        $res = $docModel->upload(
            $_FILES['file'],
            $projectId,
            $userId,
            $_POST['parentId'] ?? null,
            $_POST['submissionType'] ?? 'rascunho',
            $_POST['notes'] ?? null
        );

        if ($res['success'] && $_SESSION['user']['role'] === 'estudante') {
            if ($project && $project['advisorId']) {
                \App\Services\NotificationService::notifyProject(
                    $project['advisorId'], 
                    "O estudante " . $_SESSION['user']['name'] . " submeteu o documento: " . $_FILES['file']['name'],
                    "Nova Entrega de Documento",
                    true
                );
            }
        }

        echo json_encode($res);
    }

    public function listDocuments() {
        $projectId = (int)($_GET['projectId'] ?? 0);
        $projectModel = new \App\Models\Project();
        $project = $projectModel->getById($projectId);
        
        if (!$project || !\App\Policies\ProjectPolicy::canView($_SESSION['user'], $project)) {
            http_response_code(403);
            echo json_encode([]);
            return;
        }

        echo json_encode((new \App\Models\Document())->getByProject($projectId));
    }

    public function downloadDocument() {
        $id = (int)($_GET['id'] ?? 0);
        
        $db = \App\Core\Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT projectId, filename, original_name FROM documents WHERE id = ?");
        $stmt->execute([$id]);
        $doc = $stmt->fetch();
        
        if (!$doc) {
            http_response_code(404);
            return;
        }

        $projectModel = new \App\Models\Project();
        $project = $projectModel->getById($doc['projectId']);
        
        if (!$project || !\App\Policies\ProjectPolicy::canView($_SESSION['user'], $project)) {
            http_response_code(403);
            echo "Acesso proibido.";
            return;
        }

        $path = \App\Models\Document::UPLOAD_DIR . $doc['filename'];
        if (file_exists($path)) {
            $safeOriginalName = str_replace('"', '', $doc['original_name']);
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="'.$safeOriginalName.'"');
            readfile($path);
            exit;
        }
        http_response_code(404);
    }

    public function deleteDocument() {
        $data = json_decode(file_get_contents('php://input'), true);
        $id = (int)($data['id'] ?? 0);

        if (!$id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'ID é obrigatório']);
            return;
        }

        $db = \App\Core\Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT projectId, uploadedBy, filename FROM documents WHERE id = ?");
        $stmt->execute([$id]);
        $doc = $stmt->fetch();

        if (!$doc) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Documento não encontrado']);
            return;
        }

        $user = $_SESSION['user'];
        // Apenas o uploader, admin ou professor podem eliminar
        if ($user['role'] !== 'admin' && $user['role'] !== 'professor' && $doc['uploadedBy'] != $user['id']) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Sem permissão para eliminar este documento']);
            return;
        }

        // [M5] Verificar se o documento está referenciado na Biblioteca Virtual
        $libCheck = $db->prepare(
            "SELECT COUNT(*) FROM library WHERE file_path LIKE :pattern"
        );
        $libCheck->execute(['pattern' => '%' . $doc['filename'] . '%']);
        if ((int)$libCheck->fetchColumn() > 0) {
            http_response_code(409);
            echo json_encode([
                'success' => false,
                'message' => 'Este documento está publicado na Biblioteca Virtual e não pode ser eliminado directamente. Remova-o da biblioteca antes de continuar.'
            ]);
            return;
        }

        // Eliminar ficheiro físico
        $filePath = \App\Models\Document::UPLOAD_DIR . $doc['filename'];
        if (file_exists($filePath)) {
            unlink($filePath);
        }

        // Eliminar registo da BD
        $del = $db->prepare("DELETE FROM documents WHERE id = ?");
        $success = $del->execute([$id]);

        echo json_encode(['success' => $success]);
    }
}
