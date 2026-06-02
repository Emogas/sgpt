<?php

namespace App\Controllers;

use App\Models\Project;
use App\Services\NotificationService;
use App\Middleware\AuthMiddleware;
use App\Policies\ProjectPolicy;

class ProjectController
{
    public function __construct()
    {
        header('Content-Type: application/json');
        AuthMiddleware::check();
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            \App\Core\CSRF::verify();
        }
    }

    /**
     * Lista projectos de acordo com o papel do utilizador:
     * - admin/professor: todos os projetos
     * - estudante: apenas os seus próprios ou onde é membro do grupo
     */
    public function listProjects()
    {
        $projectModel = new Project();
        $user = $_SESSION['user'];

        // Usar a nova query otimizada
        $visible = $projectModel->getSummary($user['id'], $user['role']);
        
        echo json_encode($visible);
    }

    public function saveProject()
    {
        AuthMiddleware::requireRole('admin', 'professor', 'estudante');
        $data = json_decode(file_get_contents('php://input'), true);
        if (!$data) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Dados inválidos']);
            return;
        }

        $projectModel = new Project();
        if (isset($data['id'])) {
            $project = $projectModel->getById($data['id']);
            if (!$project || !\App\Policies\ProjectPolicy::canEdit($_SESSION['user'], $project)) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Sem permissão para editar este projeto.']);
                return;
            }
        } else {
            // Check for duplicates on new project
            if ($projectModel->findByTitle($data['title'])) {
                echo json_encode(['success' => false, 'message' => 'Este projecto já está presente no sistema']);
                return;
            }
        }

        $projectModel = new \App\Models\Project();
        $existingProject = null;
        if (isset($data['id']) && $data['id']) {
            $existingProject = $projectModel->getById($data['id']);
        }

        if ($_SESSION['user']['role'] === 'estudante') {
            // Se for novo projeto
            if (!$existingProject) {
                if (!isset($data['studentId']) || $data['studentId'] != $_SESSION['user']['id']) {
                    http_response_code(403);
                    echo json_encode(['success' => false, 'message' => 'Estudantes só podem criar projetos para si mesmos.']);
                    return;
                }
            } else {
                // Se for atualização, verificar se é o dono ou membro do grupo
                $isOwner = $existingProject['studentId'] == $_SESSION['user']['id'];
                $isMember = false;
                
                // Verificar se é membro do grupo
                $db = \App\Core\Database::getInstance()->getConnection();
                $stmt = $db->prepare("SELECT COUNT(*) FROM group_members gm JOIN `groups` g ON gm.groupId = g.id WHERE g.projectId = :pid AND gm.studentId = :sid");
                $stmt->execute(['pid' => $data['id'], 'sid' => $_SESSION['user']['id']]);
                if ($stmt->fetchColumn() > 0) $isMember = true;

                if (!$isOwner && !$isMember) {
                    http_response_code(403);
                    echo json_encode(['success' => false, 'message' => 'Você não tem permissão para editar este projeto.']);
                    return;
                }
                
                // Whitelist de campos permitidos para estudantes (evita mass assignment)
                $allowedFields = ['title', 'description', 'courseId', 'area', 'type', 'objectives', 'techStack', 'scope', 'phases', 'tasks', 'schedule'];
                $filteredData = [];
                foreach ($allowedFields as $field) {
                    if (isset($data[$field])) {
                        $filteredData[$field] = $data[$field];
                    }
                }
                
                // Mesclar apenas os campos permitidos com os dados existentes
                $data = array_merge($existingProject, $filteredData);
            }
        }

        $projectService = new \App\Services\ProjectService();
        $success = $projectService->saveProjectWithDetails($data);
        
        if ($success) {
            if (!isset($data['id'])) {
                // Novo projecto — notificar admins
                \App\Services\NotificationService::notifyAdmins(
                    "Novo Projecto Registado",
                    "O projecto '" . $data['title'] . "' foi cadastrado no sistema por " . $_SESSION['user']['name'] . ".",
                    'info'
                );
            } else if ($_SESSION['user']['role'] === 'estudante') {
                // Actualização pelo estudante — notificar APENAS o orientador e/ou coordenador
                $updatedProject = $projectModel->getById($data['id']);
                if ($updatedProject && !empty($updatedProject['advisorId'])) {
                    \App\Services\NotificationService::notifyProject(
                        $updatedProject['advisorId'],
                        "O grupo do projecto '" . $updatedProject['title'] . "' actualizou o plano de trabalho.",
                        'Plano de Trabalho Atualizado',
                        true
                    );
                }
                if ($updatedProject && !empty($updatedProject['coordinatorId']) && $updatedProject['coordinatorId'] != $updatedProject['advisorId']) {
                    \App\Services\NotificationService::notifyProject(
                        $updatedProject['coordinatorId'],
                        "O grupo do projecto '" . $updatedProject['title'] . "' actualizou o plano de trabalho.",
                        'Plano de Trabalho Atualizado'
                    );
                }
            }

            if (isset($data['studentId']) && !isset($data['id'])) {
                NotificationService::notifyProject($data['studentId'], "Você foi associado ao projeto: " . $data['title'], 'Atualização de Projeto', true);
            }
            if (isset($data['advisorId']) && !isset($data['id'])) {
                NotificationService::notifyProject($data['advisorId'], "Você é o orientador do projeto: " . $data['title'], 'Atualização de Projeto', true);
            }
        }

        echo json_encode(['success' => $success]);
    }

    public function deleteProject()
    {
        AuthMiddleware::requireRole('admin', 'professor');
        $data = json_decode(file_get_contents('php://input'), true);
        $projectModel = new \App\Models\Project();
        $project = $projectModel->getById($data['id']);
        
        if (!$project || !ProjectPolicy::canDelete($_SESSION['user'], $project)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Sem permissão para eliminar este projeto.']);
            return;
        }
        
        echo json_encode(['success' => $projectModel->delete($data['id'])]);
    }

    public function uploadProjectFile()
    {
        // Deprecated: O sistema agora usa exclusivamente a pipeline do DocumentController (tabela documents).
        // Redireciona a chamada para o controlador correto internamente para retrocompatibilidade temporal.
        $docController = new \App\Controllers\DocumentController();
        $docController->uploadDocument();
    }

    public function cloneProject()
    {
        AuthMiddleware::requireRole('admin', 'professor');
        $data = json_decode(file_get_contents('php://input'), true);
        if (!isset($data['projectId'])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'ID do projeto necessário']);
            return;
        }

        $projectModel = new \App\Models\Project();
        $project = $projectModel->getById($data['projectId']);
        if (!$project || !\App\Policies\ProjectPolicy::canView($_SESSION['user'], $project)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Sem permissão para visualizar/clonar este projeto']);
            return;
        }

        $projectService = new \App\Services\ProjectService();
        $newId = $projectService->cloneProject($data['projectId'], $data['studentId'] ?? null);

        echo json_encode(['success' => (bool)$newId, 'newProjectId' => $newId]);
    }

    public function saveEvaluation()
    {
        AuthMiddleware::requireRole('professor', 'admin');
        $data = json_decode(file_get_contents('php://input'), true);
        
        $validator = new \App\Core\Validator();
        $validator->required($data, ['projectId', 'evaluatorId', 'score', 'rubrics']);
        $validator->respond();

        $projectModel = new \App\Models\Project();
        $project = $projectModel->getById($data['projectId']);
        
        if (!$project) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Projecto não encontrado']);
            return;
        }
        
        if (!\App\Policies\ProjectPolicy::canEdit($_SESSION['user'], $project)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Sem permissão para avaliar este projeto']);
            return;
        }
        
        $project['evaluation'] = [
            'score' => $data['score'],
            'feedback' => $data['feedback'] ?? '',
            'recommendations' => $data['recommendations'] ?? '',
            'rubrics' => $data['rubrics'],
            'date' => date('Y-m-d H:i:s'),
            'evaluatorId' => $_SESSION['user']['id']
        ];

        // [M2] Actualizar status consoante a nota
        if ($data['score'] >= 10) {
            $project['status'] = 'Aprovado';
        } else {
            $project['status'] = 'Reprovado';
        }
        
        $success = $projectModel->save($project);
        
        if ($success) {
            $logModel = new \App\Models\Log();
            $logModel->add($_SESSION['user']['id'], 'PROJECT_EVALUATED', "Projeto ID: {$data['projectId']} - Nota: {$data['score']}");

            // [M1] Notificar o estudante dono do resultado da avaliação
            $resultadoTexto = $data['score'] >= 10 ? 'APROVADO ✅' : 'REPROVADO ❌';
            $mensagemBase = "O seu projecto '" . $project['title'] . "' foi avaliado com a nota {$data['score']}/20 — {$resultadoTexto}.";
            if (!empty($data['feedback'])) {
                $mensagemBase .= " Comentário: " . $data['feedback'];
            }

            if (!empty($project['studentId'])) {
                \App\Services\NotificationService::dispatch(
                    $project['studentId'],
                    'Resultado da Avaliação',
                    $mensagemBase,
                    'project',
                    $data['score'] >= 10 ? 'low' : 'high',
                    true
                );
            }

            // [M1] Notificar todos os membros do grupo
            $db = \App\Core\Database::getInstance()->getConnection();
            $memberStmt = $db->prepare(
                "SELECT DISTINCT gm.studentId FROM group_members gm
                 JOIN `groups` g ON gm.groupId = g.id
                 WHERE g.projectId = :pid AND gm.studentId != :ownerId"
            );
            $memberStmt->execute(['pid' => $project['id'], 'ownerId' => $project['studentId'] ?? 0]);
            $membros = $memberStmt->fetchAll(\PDO::FETCH_COLUMN);
            foreach ($membros as $membroId) {
                \App\Services\NotificationService::dispatch(
                    $membroId,
                    'Resultado da Avaliação',
                    $mensagemBase,
                    'project',
                    $data['score'] >= 10 ? 'low' : 'high',
                    true
                );
            }

            // Integração Automática com a Biblioteca
            if ($data['score'] >= 10) {
                $library = new \App\Models\Library();
                if (!$library->isProjectInLibrary($project['id'])) {
                    // Tenta encontrar o documento mais recente com base na versão
                    $stmt = $db->prepare(
                        "SELECT filename FROM documents
                         WHERE projectId = ?
                         ORDER BY version DESC, uploaded_at DESC
                         LIMIT 1"
                    );
                    $stmt->execute([$project['id']]);
                    $finalDoc = $stmt->fetch();

                    // [M3] Só insere na biblioteca se existir documento final
                    if ($finalDoc) {
                        $finalDocPath = 'storage/documents/' . $finalDoc['filename'];
                        $library->add([
                            'title'       => "Projecto: " . $project['title'],
                            'description' => "Trabalho de Fim de Curso realizado por " . ($project['studentName'] ?? 'N/A') . " e aprovado com nota " . $data['score'] . ".",
                            'file_path'   => $finalDocPath,
                            'category'    => 'Projeto',
                            'projectId'   => $project['id'],
                            'uploadedBy'  => $data['evaluatorId']
                        ]);
                    } else {
                        // [M3] Avisar o avaliador: projecto aprovado mas sem documento submetido
                        \App\Services\NotificationService::dispatch(
                            $data['evaluatorId'],
                            'Aviso: Projecto sem Documento Final',
                            "O projecto '" . $project['title'] . "' foi aprovado mas não tem documentos submetidos. Por favor peça ao grupo para submeter o documento final antes de publicar na biblioteca.",
                            'system',
                            'high',
                            false
                        );
                    }
                }
            }
        }
        
        echo json_encode(['success' => $success]);
    }
}
