<?php
namespace App\Models;

use App\Core\Database;

class Task {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    public function getById(int $id): ?array {
        $stmt = $this->db->prepare("SELECT * FROM tasks WHERE id = ?");
        $stmt->execute([$id]);
        $task = $stmt->fetch();
        return $task ?: null;
    }

    public function getByProject(int $projectId): array {
        $stmt = $this->db->prepare(
            "SELECT t.*, u.name as assigneeName 
             FROM tasks t 
             LEFT JOIN users u ON t.assigneeId = u.id
             WHERE t.projectId = ? AND t.parentTaskId IS NULL
             ORDER BY t.position ASC"
        );
        $stmt->execute([$projectId]);
        $tasks = $stmt->fetchAll();
        foreach ($tasks as &$task) {
            $task['subtasks'] = $this->getSubtasks($task['id']);
            $task['checklists'] = $this->getChecklists($task['id']);
        }
        return $tasks;
    }

    public function getSubtasks(int $parentId): array {
        $stmt = $this->db->prepare("SELECT * FROM tasks WHERE parentTaskId = ? ORDER BY position");
        $stmt->execute([$parentId]);
        return $stmt->fetchAll();
    }

    public function getChecklists(int $taskId): array {
        $stmt = $this->db->prepare("SELECT * FROM task_checklists WHERE taskId = ?");
        $stmt->execute([$taskId]);
        return $stmt->fetchAll();
    }

    public function save(array $data): int|false {
        $userId = $_SESSION['user']['id'] ?? null;
        if (!$userId) return false; // rejeitar se sem sessão válida
        
        if (!empty($data['id'])) {
            // Get previous state for history
            $prevStmt = $this->db->prepare("SELECT status FROM tasks WHERE id = ?");
            $prevStmt->execute([$data['id']]);
            $prevState = $prevStmt->fetchColumn();

            $stmt = $this->db->prepare(
                "UPDATE tasks SET title=?, description=?, status=?, priority=?, 
                 assigneeId=?, startDate=?, deadline=?, position=?, progress=?, parentTaskId=? WHERE id=?"
            );
            $stmt->execute([
                $data['title'], $data['description'] ?? null,
                $data['status'] ?? 'todo', $data['priority'] ?? 'medium',
                $data['assigneeId'] ?? null, $data['startDate'] ?? null, $data['deadline'] ?? null,
                $data['position'] ?? 0, $data['progress'] ?? 0, 
                $data['parentTaskId'] ?? null, $data['id']
            ]);
            
            if ($prevState !== ($data['status'] ?? 'todo')) {
                $this->addHistory($data['id'], $userId, 'status_change', $prevState, $data['status'] ?? 'todo');
            }

            return $data['id'];
        } else {
            $stmt = $this->db->prepare(
                "INSERT INTO tasks (projectId, title, description, status, priority, assigneeId, startDate, deadline, parentTaskId, position, progress)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?)"
            );
            $stmt->execute([
                $data['projectId'], $data['title'],
                $data['description'] ?? null, $data['status'] ?? 'todo',
                $data['priority'] ?? 'medium', $data['assigneeId'] ?? null,
                $data['startDate'] ?? null, $data['deadline'] ?? null, $data['parentTaskId'] ?? null,
                $data['position'] ?? 0, $data['progress'] ?? 0
            ]);
            
            $newId = (int)$this->db->lastInsertId();
            $this->addHistory($newId, $userId, 'created', null, $data['status'] ?? 'todo');
            return $newId;
        }
    }

    public function updateStatus(int $id, string $status): bool {
        $userId = $_SESSION['user']['id'] ?? 1;
        $prevStmt = $this->db->prepare("SELECT status FROM tasks WHERE id = ?");
        $prevStmt->execute([$id]);
        $prevState = $prevStmt->fetchColumn();

        $stmt = $this->db->prepare("UPDATE tasks SET status=? WHERE id=?");
        $result = $stmt->execute([$status, $id]);
        
        if ($result && $prevState !== $status) {
            $this->addHistory($id, $userId, 'status_change', $prevState, $status);
        }
        
        return $result;
    }

    public function addHistory(int $taskId, int $userId, string $action, ?string $prevState, ?string $newState): bool {
        $stmt = $this->db->prepare(
            "INSERT INTO task_history (taskId, userId, action, previous_state, new_state) VALUES (?, ?, ?, ?, ?)"
        );
        return $stmt->execute([$taskId, $userId, $action, $prevState, $newState]);
    }

    public function getHistory(int $taskId): array {
        $stmt = $this->db->prepare(
            "SELECT h.*, u.name as userName FROM task_history h LEFT JOIN users u ON h.userId = u.id WHERE h.taskId = ? ORDER BY h.created_at DESC"
        );
        $stmt->execute([$taskId]);
        return $stmt->fetchAll();
    }

    public function delete(int $id): bool {
        $stmt = $this->db->prepare("DELETE FROM tasks WHERE id=?");
        return $stmt->execute([$id]);
    }

    public function getKanbanBoard(int $projectId): array {
        $tasks = $this->getByProject($projectId);
        return [
            'todo'  => array_filter($tasks, fn($t) => $t['status'] === 'todo'),
            'doing' => array_filter($tasks, fn($t) => $t['status'] === 'doing'),
            'done'  => array_filter($tasks, fn($t) => $t['status'] === 'done'),
        ];
    }
}
