<?php

namespace App\Models;

use App\Core\Database;
use PDO;

/**
 * Project - Modelo de Dados para Projectos
 * ===================================================================
 * Gere a persistência e recuperação de dados de projectos, incluindo:
 * - Join com cursos, estudantes e orientadores.
 * - Recuperação relacional de fases e tarefas de cada projecto.
 */
class Project
{
    private $db;
    private $table = 'projects';

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    public function getAll()
    {
        $query = "SELECT p.*, c.name as courseName, u.name as studentName, a.name as advisorName,
                  (SELECT GROUP_CONCAT(gm.studentId) FROM group_members gm JOIN `groups` g ON gm.groupId = g.id WHERE g.projectId = p.id) as memberIds
                  FROM {$this->table} p
                  LEFT JOIN courses c ON p.courseId = c.id
                  LEFT JOIN users u ON p.studentId = u.id
                  LEFT JOIN users a ON p.advisorId = a.id
                  GROUP BY p.id";
        $projects = $this->db->query($query)->fetchAll();

        if (empty($projects)) return [];
        
        $projectIds = array_column($projects, 'id');
        $placeholders = implode(',', array_fill(0, count($projectIds), '?'));

        $stmt = $this->db->prepare("SELECT * FROM project_phases WHERE project_id IN ($placeholders) ORDER BY id ASC");
        $stmt->execute($projectIds);
        $allPhases = $stmt->fetchAll();

        $allTasks = [];
        if (!empty($allPhases)) {
            $phaseIds = array_column($allPhases, 'id');
            $placeholders2 = implode(',', array_fill(0, count($phaseIds), '?'));
            $taskStmt = $this->db->prepare("SELECT * FROM project_tasks WHERE phase_id IN ($placeholders2) ORDER BY id ASC");
            $taskStmt->execute($phaseIds);
            $allTasks = $taskStmt->fetchAll();
        }

        $tasksByPhase = [];
        foreach ($allTasks as $task) {
            $tasksByPhase[$task['phase_id']][] = $task;
        }
        
        $phasesByProject = [];
        foreach ($allPhases as &$phase) {
            $phase['tasks'] = $tasksByPhase[$phase['id']] ?? [];
            $phasesByProject[$phase['project_id']][] = $phase;
        }

        foreach ($projects as &$project) {
            $project['phases'] = $phasesByProject[$project['id']] ?? [];
            $project['feedback'] = json_decode($project['feedback'] ?? '[]', true);
            $project['schedule'] = json_decode($project['schedule'] ?? '[]', true);
            $project['evaluation'] = json_decode($project['evaluation'] ?? 'null', true);
        }

        return $projects;
    }

    /**
     * Otimizado: Carrega apenas resumo de projetos para listagem rápida.
     * Ignora JSON fields, phases e tasks.
     * Pode filtrar por utilizador.
     */
    public function getSummary($userId = null, $role = null)
    {
        // Se for estudante, filtrar pelos projetos próprios ou onde é membro do grupo
        if ($role === 'estudante' && $userId) {
            $query = "SELECT p.id, p.title, p.description, p.courseId, p.area, p.type, 
                             p.studentId, p.advisorId, p.status, p.startDate, p.endDate,
                             c.name as courseName, u.name as studentName, a.name as advisorName,
                             (SELECT GROUP_CONCAT(gm.studentId) FROM group_members gm JOIN `groups` g ON gm.groupId = g.id WHERE g.projectId = p.id) as memberIds
                      FROM {$this->table} p
                      LEFT JOIN courses c ON p.courseId = c.id
                      LEFT JOIN users u ON p.studentId = u.id
                      LEFT JOIN users a ON p.advisorId = a.id
                      WHERE p.studentId = :userId OR p.id IN (
                          SELECT g.projectId FROM group_members gm JOIN `groups` g ON gm.groupId = g.id WHERE gm.studentId = :userId2
                      )
                      GROUP BY p.id";
            $stmt = $this->db->prepare($query);
            $stmt->execute(['userId' => $userId, 'userId2' => $userId]);
            return $stmt->fetchAll();
        }

        // Se for professor ou admin, carregar todos sem filtro restrito
        $query = "SELECT p.id, p.title, p.description, p.courseId, p.area, p.type, 
                         p.studentId, p.advisorId, p.status, p.startDate, p.endDate,
                         c.name as courseName, u.name as studentName, a.name as advisorName,
                         (SELECT GROUP_CONCAT(gm.studentId) FROM group_members gm JOIN `groups` g ON gm.groupId = g.id WHERE g.projectId = p.id) as memberIds
                  FROM {$this->table} p
                  LEFT JOIN courses c ON p.courseId = c.id
                  LEFT JOIN users u ON p.studentId = u.id
                  LEFT JOIN users a ON p.advisorId = a.id
                  GROUP BY p.id";
        return $this->db->query($query)->fetchAll();
    }

    public function getById($id)
    {
        $query = "SELECT p.*, c.name as courseName, u.name as studentName, a.name as advisorName,
                  (SELECT GROUP_CONCAT(gm.studentId) FROM group_members gm JOIN `groups` g ON gm.groupId = g.id WHERE g.projectId = p.id) as memberIds
                  FROM {$this->table} p
                  LEFT JOIN courses c ON p.courseId = c.id
                  LEFT JOIN users u ON p.studentId = u.id
                  LEFT JOIN users a ON p.advisorId = a.id
                  WHERE p.id = :id";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        $row = $stmt->fetch();
        
        if ($row) {
            $phaseQuery = "SELECT * FROM project_phases WHERE project_id = :pid ORDER BY id ASC";
            $phaseStmt = $this->db->prepare($phaseQuery);
            $phaseStmt->execute(['pid' => $row['id']]);
            $row['phases'] = $phaseStmt->fetchAll();

            if (!empty($row['phases'])) {
                $phaseIds = array_column($row['phases'], 'id');
                $placeholders = implode(',', array_fill(0, count($phaseIds), '?'));
                $taskStmt = $this->db->prepare("SELECT * FROM project_tasks WHERE phase_id IN ($placeholders) ORDER BY id ASC");
                $taskStmt->execute($phaseIds);
                $allTasks = $taskStmt->fetchAll();

                $tasksByPhase = [];
                foreach ($allTasks as $task) {
                    $tasksByPhase[$task['phase_id']][] = $task;
                }

                foreach ($row['phases'] as &$phase) {
                    $phase['tasks'] = $tasksByPhase[$phase['id']] ?? [];
                }
            }

            $row['feedback'] = json_decode($row['feedback'] ?? '[]', true);
            $row['schedule'] = json_decode($row['schedule'] ?? '[]', true);
            $row['evaluation'] = json_decode($row['evaluation'] ?? 'null', true);
        }
        return $row;
    }

    public function findByTitle($title)
    {
        $query = "SELECT * FROM {$this->table} WHERE title = :title LIMIT 1";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':title', $title);
        $stmt->execute();
        return $stmt->fetch();
    }

    public function getStats()
    {
        $query = "SELECT COUNT(*) as total FROM {$this->table} WHERE archived = 0";
        return $this->db->query($query)->fetch()['total'];
    }

    public function save($data)
    {
        // Fields that should be JSON encoded
        $jsonFields = ['tasks', 'feedback', 'schedule', 'evaluation', 'phases'];
        foreach ($jsonFields as $field) {
            if (isset($data[$field]) && !is_string($data[$field])) {
                $data[$field] = json_encode($data[$field]);
            } elseif (!isset($data[$field])) {
                $data[$field] = in_array($field, ['tasks', 'feedback', 'schedule', 'phases']) ? '[]' : 'null';
            }
        }

        if (isset($data['id']) && $data['id']) {
            $query = "UPDATE {$this->table} SET 
                title = :title, 
                description = :description, 
                courseId = :courseId, 
                area = :area,
                type = :type,
                advisorId = :advisorId, 
                studentId = :studentId, 
                coordinatorId = :coordinatorId,
                startDate = :startDate, 
                endDate = :endDate,
                status = :status, 
                phases = :phases,
                scope = :scope,
                objectives = :objectives,
                techStack = :techStack,
                tasks = :tasks, 
                feedback = :feedback, 
                schedule = :schedule, 
                evaluation = :evaluation,
                archived = :archived
                WHERE id = :id";
            
            $stmt = $this->db->prepare($query);
            $params = [
                'title' => $data['title'],
                'description' => $data['description'] ?? '',
                'courseId' => $data['courseId'] ?? null,
                'area' => $data['area'] ?? '',
                'type' => $data['type'] ?? 'Individual',
                'advisorId' => $data['advisorId'] ?? null,
                'studentId' => $data['studentId'] ?? null,
                'coordinatorId' => $data['coordinatorId'] ?? null,
                'startDate' => $data['startDate'] ?? null,
                'endDate' => $data['endDate'] ?? null,
                'status' => $data['status'] ?? 'Pendente',
                'phases' => $data['phases'],
                'scope' => $data['scope'] ?? '',
                'objectives' => $data['objectives'] ?? '',
                'techStack' => $data['techStack'] ?? '',
                'tasks' => $data['tasks'],
                'feedback' => $data['feedback'],
                'schedule' => $data['schedule'],
                'evaluation' => $data['evaluation'],
                'archived' => $data['archived'] ?? 0,
                'id' => $data['id']
            ];
            return $stmt->execute($params);
        } else {
            $query = "INSERT INTO {$this->table} 
                (title, description, courseId, area, type, advisorId, studentId, coordinatorId, startDate, endDate, status, phases, scope, objectives, techStack, tasks, feedback, schedule, evaluation, archived) 
                VALUES 
                (:title, :description, :courseId, :area, :type, :advisorId, :studentId, :coordinatorId, :startDate, :endDate, :status, :phases, :scope, :objectives, :techStack, :tasks, :feedback, :schedule, :evaluation, :archived)";
            
            $stmt = $this->db->prepare($query);
            return $stmt->execute([
                'title' => $data['title'],
                'description' => $data['description'] ?? '',
                'courseId' => $data['courseId'] ?? null,
                'area' => $data['area'] ?? '',
                'type' => $data['type'] ?? 'Individual',
                'advisorId' => $data['advisorId'] ?? null,
                'studentId' => $data['studentId'] ?? null,
                'coordinatorId' => $data['coordinatorId'] ?? null,
                'startDate' => $data['startDate'] ?? null,
                'endDate' => $data['endDate'] ?? null,
                'status' => $data['status'] ?? 'Pendente',
                'phases' => $data['phases'],
                'scope' => $data['scope'] ?? '',
                'objectives' => $data['objectives'] ?? '',
                'techStack' => $data['techStack'] ?? '',
                'tasks' => $data['tasks'],
                'feedback' => $data['feedback'],
                'schedule' => $data['schedule'],
                'evaluation' => $data['evaluation'],
                'archived' => $data['archived'] ?? 0
            ]);
        }
    }

    public function delete($id)
    {
        $query = "DELETE FROM {$this->table} WHERE id = :id";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':id', $id);
        return $stmt->execute();
    }
}
