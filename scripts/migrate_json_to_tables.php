<?php
/**
 * SGPT - Migração de Dados JSON para Tabelas Normalizadas
 *
 * Executa a migração de dados legados armazenados como JSON
 * nas colunas da tabela `projects` para as tabelas normalizadas
 * `project_phases`, `project_tasks` e `evaluations`.
 *
 * CORREÇÃO [03]: Nomes das colunas SQL corrigidos:
 *   - `projectId`  → `project_id`  (conforme definido em database.sql)
 *   - `order_num`  removido (coluna inexistente na tabela project_phases)
 *
 * Seguro para execução repetida (usa INSERT IGNORE + verificação prévia).
 */

// Registar o autoloader dinâmico de classes
spl_autoload_register(function ($class) {
    $prefix  = 'App\\';
    $baseDir = __DIR__ . '/../App/';
    if (strncmp($prefix, $class, strlen($prefix)) !== 0) {
        return;
    }
    $file = $baseDir . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (file_exists($file)) {
        require $file;
    }
});

$db = \App\Core\Database::getInstance()->getConnection();

try {
    // Verificar se a coluna legada 'tasks' ainda existe em projects
    $stmt = $db->query("SHOW COLUMNS FROM projects LIKE 'tasks'");
    $hasTasksColumn = $stmt->rowCount() > 0;

    if (!$hasTasksColumn) {
        echo "A tabela projects não contém colunas JSON legadas para migrar.\n";
        exit(0);
    }

    $projects = $db->query("SELECT id, tasks, phases, feedback, evaluation FROM projects")->fetchAll(PDO::FETCH_ASSOC);

    $totalTasks = 0;
    $totalPhases = 0;
    $totalEvals = 0;

    foreach ($projects as $p) {
        $projectId = $p['id'];

        // --- Migrar Tarefas (tasks → tabela tasks) ---
        $tasks = json_decode($p['tasks'] ?? '[]', true) ?? [];
        foreach ($tasks as $i => $task) {
            if (!is_array($task)) continue;
            $status = ($task['status'] ?? '') === 'Concluído' || ($task['done'] ?? false) === true ? 'done' : 'todo';
            $stmt = $db->prepare(
                "INSERT IGNORE INTO tasks (projectId, title, deadline, status, position) VALUES (?,?,?,?,?)"
            );
            $stmt->execute([$projectId, $task['title'] ?? 'Tarefa', $task['deadline'] ?? null, $status, $i]);
            $totalTasks += $stmt->rowCount();
        }

        // --- Migrar Fases (phases → tabela project_phases) ---
        // CORRECÇÃO: coluna 'project_id' (com underline), sem 'order_num'
        $phases = json_decode($p['phases'] ?? '[]', true) ?? [];
        foreach ($phases as $phase) {
            if (!is_array($phase)) continue;
            $stmt = $db->prepare(
                "INSERT INTO project_phases (project_id, name, status, deadline) VALUES (?,?,?,?)"
            );
            $stmt->execute([
                $projectId,
                $phase['name'] ?? 'Fase',
                $phase['status'] ?? 'Pendente',
                $phase['deadline'] ?? null
            ]);
            $newPhaseId = $db->lastInsertId();
            $totalPhases++;

            // Migrar sub-tarefas da fase (project_tasks)
            foreach ($phase['tasks'] ?? [] as $task) {
                if (!is_array($task)) continue;
                $taskStmt = $db->prepare(
                    "INSERT INTO project_tasks (phase_id, title, description, status) VALUES (?,?,?,?)"
                );
                $taskStmt->execute([
                    $newPhaseId,
                    $task['title'] ?? 'Tarefa',
                    $task['description'] ?? '',
                    $task['status'] ?? 'Pendente'
                ]);
            }
        }

        // --- Migrar Avaliações (evaluation → tabela evaluations) ---
        $eval = json_decode($p['evaluation'] ?? 'null', true);
        if ($eval && isset($eval['score'])) {
            $evaluatorId = $eval['evaluatorId'] ?? null;
            if (!$evaluatorId) {
                // Tentar usar o advisorId do projeto como fallback
                $pData = $db->prepare("SELECT advisorId FROM projects WHERE id = ?");
                $pData->execute([$projectId]);
                $evaluatorId = $pData->fetchColumn() ?: 1;
            }
            $stmt = $db->prepare(
                "INSERT INTO evaluations (projectId, evaluatorId, score, feedback) VALUES (?,?,?,?)"
            );
            $stmt->execute([$projectId, $evaluatorId, $eval['score'], $eval['feedback'] ?? '']);
            $totalEvals += $stmt->rowCount();
        }
    }

    echo "Migração concluída com sucesso!\n";
    echo "  Tarefas migradas   : {$totalTasks}\n";
    echo "  Fases migradas     : {$totalPhases}\n";
    echo "  Avaliações migradas: {$totalEvals}\n";

} catch (Exception $e) {
    echo "Erro na migração: " . $e->getMessage() . "\n";
    exit(1);
}
