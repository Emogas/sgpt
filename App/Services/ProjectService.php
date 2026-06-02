<?php

namespace App\Services;

use App\Models\Project;
use App\Core\Database;

class ProjectService
{
    private $db;
    private $projectModel;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
        $this->projectModel = new Project();
    }

    /**
     * Salva um projeto e suas fases/tarefas relacionadas
     */
    public function saveProjectWithDetails($data)
    {
        try {
            $this->db->beginTransaction();

            // 1. Salvar o projeto base
            // Removemos phases e tasks do array principal pois serão salvas em tabelas separadas
            $projectData = $data;
            $phases = $data['phases'] ?? [];
            unset($projectData['phases'], $projectData['tasks']);

            $success = $this->projectModel->save($projectData);
            if (!$success) {
                throw new \Exception("Erro ao salvar projeto base");
            }

            // Usar !empty() para garantir que string vazia '' não é tratada como ID válido
            // Evita que um campo 'id' vazio force um UPDATE em vez de INSERT
            $projectId = !empty($data['id']) ? $data['id'] : $this->db->lastInsertId();

            // 2. Processar Fases e Tarefas (apenas se fornecidas no novo formato)
            if (!empty($phases)) {
                // Para simplificar, vamos remover as fases antigas e inserir as novas
                // Numa aplicação real, faríamos um diff (update/delete/insert)
                $this->db->prepare("DELETE FROM project_phases WHERE project_id = ?")->execute([$projectId]);

                foreach ($phases as $phase) {
                    $stmt = $this->db->prepare("INSERT INTO project_phases (project_id, name, status, deadline) VALUES (?, ?, ?, ?)");
                    $stmt->execute([
                        $projectId,
                        $phase['name'],
                        $phase['status'] ?? 'Pendente',
                        $phase['deadline'] ?? null
                    ]);
                    $phaseId = $this->db->lastInsertId();

                    if (!empty($phase['tasks'])) {
                        foreach ($phase['tasks'] as $task) {
                            $taskStmt = $this->db->prepare("INSERT INTO project_tasks (phase_id, title, description, status) VALUES (?, ?, ?, ?)");
                            $taskStmt->execute([
                                $phaseId,
                                $task['title'],
                                $task['description'] ?? '',
                                $task['status'] ?? 'Pendente'
                            ]);
                        }
                    }
                }
            }

            $this->db->commit();
            return true;
        } catch (\Exception $e) {
            $this->db->rollBack();
            error_log("ProjectService Error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Clona um projeto existente (útil para templates)
     */
    public function cloneProject($projectId, $newStudentId = null)
    {
        try {
            $this->db->beginTransaction();

            // 1. Buscar projeto original
            $original = $this->projectModel->getById($projectId);
            if (!$original) throw new \Exception("Projeto original não encontrado");

            // 2. Criar novo projeto base
            $newData = $original;
            unset($newData['id'], $newData['phases'], $newData['tasks']);
            $newData['title'] = "Cópia de " . $original['title'];
            $newData['studentId'] = $newStudentId ?? $original['studentId'];
            $newData['status'] = 'Pendente';
            
            $this->projectModel->save($newData);
            $newProjectId = $this->db->lastInsertId();

            // 3. Clonar Fases e Tarefas
            foreach ($original['phases'] as $phase) {
                $stmt = $this->db->prepare("INSERT INTO project_phases (project_id, name, status) VALUES (?, ?, ?)");
                $stmt->execute([$newProjectId, $phase['name'], 'Pendente']);
                $newPhaseId = $this->db->lastInsertId();

                foreach ($phase['tasks'] ?? [] as $task) {
                    $taskStmt = $this->db->prepare("INSERT INTO project_tasks (phase_id, title, description, status) VALUES (?, ?, ?, ?)");
                    $taskStmt->execute([$newPhaseId, $task['title'], $task['description'] ?? '', 'Pendente']);
                }
            }

            $this->db->commit();
            return $newProjectId;
        } catch (\Exception $e) {
            $this->db->rollBack();
            error_log("Clone Error: " . $e->getMessage());
            return false;
        }
    }
}
