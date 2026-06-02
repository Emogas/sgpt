<?php
namespace App\Services;

use Dompdf\Dompdf;
use Dompdf\Options;
use App\Models\Project;
use App\Models\Task;

class ReportService {
    public static function generateProjectPDF(int $projectId): void {
        $projectModel = new Project();
        $taskModel = new Task();
        $project = $projectModel->getById($projectId);
        $tasks = $taskModel->getByProject($projectId);

        if (!$project) {
            http_response_code(404);
            echo "Projeto não encontrado.";
            return;
        }

        $done = count(array_filter($tasks, fn($t) => $t['status'] === 'done'));
        $progress = count($tasks) > 0 ? round($done / count($tasks) * 100) : 0;

        $title = htmlspecialchars($project['title'] ?? '', ENT_QUOTES, 'UTF-8');
        $advisorName = htmlspecialchars($project['advisorName'] ?? '', ENT_QUOTES, 'UTF-8');
        $studentName = htmlspecialchars($project['studentName'] ?? '', ENT_QUOTES, 'UTF-8');
        $status = htmlspecialchars($project['status'] ?? '', ENT_QUOTES, 'UTF-8');

        $html = "
        <html><head>
        <style>
            body { font-family: Arial, sans-serif; font-size: 12px; }
            h1 { color: #1e3a5f; } h2 { color: #2563eb; border-bottom: 1px solid #ddd; }
            table { width: 100%; border-collapse: collapse; margin: 1rem 0; }
            th { background: #2563eb; color: white; padding: 8px; text-align: left; }
            td { padding: 6px 8px; border-bottom: 1px solid #eee; }
            .badge { padding: 2px 8px; border-radius: 4px; font-size: 11px; }
            .done { background: #d1fae5; color: #065f46; }
            .todo { background: #fee2e2; color: #991b1b; }
            .doing { background: #fef3c7; color: #92400e; }
        </style>
        </head><body>
        <h1>📋 Relatório do Projecto: {$title}</h1>
        <p><strong>Orientador:</strong> {$advisorName} | 
           <strong>Estudante:</strong> {$studentName} |
           <strong>Status:</strong> {$status}</p>
        <p><strong>Período:</strong> {$project['startDate']} → {$project['endDate']}</p>
        <p><strong>Progresso:</strong> {$progress}% ({$done}/" . count($tasks) . " tarefas concluídas)</p>
        <h2>Tarefas</h2>
        <table>
            <tr><th>Tarefa</th><th>Status</th><th>Prioridade</th><th>Prazo</th></tr>";

        foreach ($tasks as $task) {
            $taskTitle = htmlspecialchars($task['title'] ?? '', ENT_QUOTES, 'UTF-8');
            $taskStatus = htmlspecialchars($task['status'] ?? '', ENT_QUOTES, 'UTF-8');
            $taskPriority = htmlspecialchars($task['priority'] ?? '', ENT_QUOTES, 'UTF-8');
            
            $html .= "<tr>
                <td>{$taskTitle}</td>
                <td><span class='badge {$taskStatus}'>{$taskStatus}</span></td>
                <td>{$taskPriority}</td>
                <td>{$task['deadline']}</td>
            </tr>";
        }
        $html .= "</table></body></html>";

        $options = new Options();
        $options->set('defaultFont', 'Arial');
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $dompdf->stream('Relatorio_Projeto_' . $projectId . '.pdf', ['Attachment' => true]);
    }
}
