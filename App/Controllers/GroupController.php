<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Middleware\AuthMiddleware;
use App\Models\Group;
use App\Models\User;
use App\Services\NotificationService;

/**
 * GroupController - Controlador de Grupos de Trabalho
 * ===================================================================
 * Gere a formação de grupos, atribuição de projectos e membros.
 * Garante que os alunos integrados num grupo recebam permissões de acesso.
 */
class GroupController extends Controller
{
    /**
     * Construtor: Configura resposta JSON e segurança (Auth/CSRF).
     */
    public function __construct()
    {
        header('Content-Type: application/json');
        AuthMiddleware::check();
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            \App\Core\CSRF::verify();
        }
    }

    /**
     * Retorna a lista de todos os grupos com os seus respectivos membros.
     */
    public function listGroups()
    {
        $groupModel = new Group();
        $groups = $groupModel->getAll();

        if (empty($groups)) {
            echo json_encode([]);
            return;
        }

        // Busca todos os membros em uma única query (Elimina N+1)
        $groupIds = array_map(function($g) { return $g['id']; }, $groups);
        $placeholders = implode(',', array_fill(0, count($groupIds), '?'));
        
        $db = \App\Core\Database::getInstance()->getConnection();
        $query = "SELECT gm.*, u.name as studentName 
                  FROM group_members gm
                  JOIN users u ON gm.studentId = u.id
                  WHERE gm.groupId IN ($placeholders)";
        $stmt = $db->prepare($query);
        $stmt->execute($groupIds);
        $allMembers = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        // Agrupa os membros pelo ID do grupo
        $membersByGroup = [];
        foreach ($allMembers as $member) {
            $membersByGroup[$member['groupId']][] = $member;
        }

        // Anexa a lista de membros a cada grupo
        foreach ($groups as &$group) {
            $group['members'] = $membersByGroup[$group['id']] ?? [];
        }

        echo json_encode($groups);
    }

    public function saveGroup()
    {
        AuthMiddleware::requireRole('admin', 'professor');
        $data = json_decode(file_get_contents('php://input'), true);
        $groupModel = new Group();
        
        // Check for duplicates on new group
        if (!isset($data['id']) || !$data['id']) {
            if ($groupModel->findByName($data['name'])) {
                echo json_encode(['success' => false, 'message' => 'Este grupo já está presente no sistema']);
                return;
            }
        }

        $groupId = $groupModel->save($data);
        $result = (bool)$groupId;

        if ($groupId && isset($data['members'])) {
            // Notify Admin of new group
            if (!isset($data['id']) || !$data['id']) {
                \App\Services\NotificationService::notifyAdmins(
                    "Novo Grupo Registado",
                    "O grupo '" . $data['name'] . "' foi cadastrado no sistema por " . $_SESSION['user']['name'] . ".",
                    'info'
                );
            }

            // Sincronizar membros: Limpar e reinserir para evitar duplicados ou orfãos
            $groupModel->clearMembers($groupId);

            // Notifications
            $groupName = $data['name'];
            $projectId = $data['projectId'];

            // Get Project details for notification
            $db = \App\Core\Database::getInstance()->getConnection();
            $stmt = $db->prepare("SELECT title, advisorId FROM projects WHERE id = :id");
            $stmt->execute(['id' => $projectId]);
            $project = $stmt->fetch();
            $projectTitle = $project ? $project['title'] : "Projecto";
            $advisorId = $project ? $project['advisorId'] : null;

            // [M4] Pré-carregar estudantes já em algum grupo deste projecto
            $alreadyInGroupStmt = $db->prepare(
                "SELECT gm.studentId FROM group_members gm
                 JOIN `groups` g ON gm.groupId = g.id
                 WHERE g.projectId = :pid AND gm.groupId != :gid"
            );
            $alreadyInGroupStmt->execute(['pid' => $projectId, 'gid' => $groupId]);
            $alreadyAssigned = $alreadyInGroupStmt->fetchAll(\PDO::FETCH_COLUMN, 0);
            $alreadyAssigned = array_map('intval', $alreadyAssigned);

            $skipped = [];
            foreach ($data['members'] as $m) {
                // [M4] Bloquear se o estudante já está noutro grupo do mesmo projecto
                if (in_array((int)$m['studentId'], $alreadyAssigned)) {
                    $skipped[] = $m['studentId'];
                    continue;
                }

                $groupModel->addMember($groupId, $m['studentId'], $m['role']);

                // Notify Student
                \App\Services\NotificationService::dispatch(
                    $m['studentId'],
                    "Novo Grupo: $groupName",
                    "Você foi adicionado ao grupo '$groupName' para o projecto '$projectTitle' com a função de '{$m['role']}'.",
                    'project',
                    'medium',
                    true
                );
            }

            // Notify Advisor if assigned
            if ($advisorId) {
                \App\Services\NotificationService::dispatch(
                    $advisorId,
                    "Novo Grupo Atribuído",
                    "O grupo '$groupName' foi formado e atribuído ao seu projecto orientado: '$projectTitle'.",
                    'project',
                    'medium',
                    true
                );
            }
        }

        $warning = !empty($skipped)
            ? count($skipped) . ' estudante(s) já pertencem a outro grupo neste projecto e não foram adicionados.'
            : null;

        echo json_encode(['success' => $result, 'id' => $groupId, 'skipped' => $skipped ?? [], 'warning' => $warning]);
    }

    public function distributeGroups()
    {
        AuthMiddleware::requireRole('admin', 'professor');
        $data = json_decode(file_get_contents('php://input'), true);
        
        $projectId = $data['projectId'] ?? null;
        $groupSize = $data['groupSize'] ?? 3;
        $courseId = $data['courseId'] ?? null;
        
        if (!$projectId) {
            echo json_encode(['success' => false, 'message' => 'ID do projeto necessário']);
            return;
        }

        $userModel = new User();
        $groupModel = new Group();
        
        // Fetch active students not yet assigned to a group for THIS project
        $query = "SELECT u.id FROM users u 
                  WHERE u.role = 'estudante' AND u.status = 1 
                  AND u.id NOT IN (
                      SELECT studentId FROM group_members gm 
                      JOIN `groups` g ON gm.groupId = g.id 
                      WHERE g.projectId = :projectId
                  )";
        
        $params = ['projectId' => $projectId];
        if ($courseId) {
            $query .= " AND u.cursoId = :courseId";
            $params['courseId'] = $courseId;
        }
        
        $stmt = $userModel->db->prepare($query);
        $stmt->execute($params);
        $students = $stmt->fetchAll(\PDO::FETCH_ASSOC);
        
        if (count($students) === 0) {
            echo json_encode(['success' => false, 'message' => 'Nenhum estudante encontrado para distribuição']);
            return;
        }

        shuffle($students);
        
        $chunks = array_chunk($students, (int)$groupSize);
        $createdGroups = 0;

        foreach ($chunks as $index => $chunk) {
            $groupName = "Grupo " . ($index + 1);
            $groupId = $groupModel->save([
                'name' => $groupName,
                'projectId' => $projectId,
                'courseId' => $courseId
            ]);
            
            if ($groupId) {
                foreach ($chunk as $student) {
                    $groupModel->addMember($groupId, $student['id'], 'Membro');
                    // Notify student
                    NotificationService::notifyProject($student['id'], "Você foi adicionado ao $groupName para o Projeto ID: $projectId", "Novo Grupo de Trabalho", true);
                }
                $createdGroups++;
            }
        }

        echo json_encode(['success' => true, 'groupsCreated' => $createdGroups]);
    }

    public function deleteGroup()
    {
        AuthMiddleware::requireRole('admin', 'professor');
        $data = json_decode(file_get_contents('php://input'), true);
        $groupModel = new Group();
        echo json_encode(['success' => $groupModel->delete($data['id'])]);
    }
}
