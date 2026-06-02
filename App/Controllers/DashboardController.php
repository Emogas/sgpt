<?php

namespace App\Controllers;

use App\Core\Controller;

class DashboardController extends Controller
{
    public function admin()
    {
        $this->render('admin');
    }

    public function professor()
    {
        $this->render('professor');
    }

    public function estudante()
    {
        $this->render('estudante');
    }

    public function dashboardStats()
    {
        header('Content-Type: application/json');
        \App\Middleware\AuthMiddleware::check();
        
        $user = $_SESSION['user'] ?? null;
        $userId = $user ? $user['id'] : 'guest';
        $role = $user ? $user['role'] : 'guest';
        
        $cacheFile = dirname(__DIR__, 2) . "/storage/cache/dashboard_stats_{$userId}.json";
        $cacheLifetime = 60; // 1 minuto para dar maior fidelidade de dados reais

        if (file_exists($cacheFile) && (time() - filemtime($cacheFile) < $cacheLifetime)) {
            echo file_get_contents($cacheFile);
            exit;
        }

        $db = \App\Core\Database::getInstance()->getConnection();
        
        $advisorId = null;
        if ($role === 'professor') {
            $advisorId = $user['id'];
        }

        if ($advisorId) {
            // Professor Stats
            $totalMentoringQuery = $db->prepare("SELECT COUNT(*) FROM projects WHERE advisorId = ? AND archived = 0");
            $totalMentoringQuery->execute([$advisorId]);
            $totalMentoring = (int) $totalMentoringQuery->fetchColumn();

            $activeProjectsQuery = $db->prepare("SELECT COUNT(*) FROM projects WHERE advisorId = ? AND status != 'Concluído' AND archived = 0");
            $activeProjectsQuery->execute([$advisorId]);
            $activeProjects = (int) $activeProjectsQuery->fetchColumn();

            // Task stats for professor's projects
            $completedTasksQuery = $db->prepare("
                SELECT COUNT(t.id) 
                FROM tasks t 
                JOIN projects p ON t.projectId = p.id 
                WHERE p.advisorId = ? AND t.status IN ('done', 'Concluído') AND p.archived = 0
            ");
            $completedTasksQuery->execute([$advisorId]);
            $completedTasks = (int) $completedTasksQuery->fetchColumn();

            $pendingTasksQuery = $db->prepare("
                SELECT COUNT(t.id) 
                FROM tasks t 
                JOIN projects p ON t.projectId = p.id 
                WHERE p.advisorId = ? AND t.status IN ('todo', 'doing', 'Em Curso', 'Pendente') AND p.archived = 0
            ");
            $pendingTasksQuery->execute([$advisorId]);
            $pendingTasks = (int) $pendingTasksQuery->fetchColumn();

            // Projects by status
            $projectsByStatusQuery = $db->prepare("
                SELECT status, COUNT(*) as count 
                FROM projects 
                WHERE advisorId = ? AND archived = 0 
                GROUP BY status
            ");
            $projectsByStatusQuery->execute([$advisorId]);
            $projectsByStatus = $projectsByStatusQuery->fetchAll(\PDO::FETCH_ASSOC);

            // Projects progress
            $projectsProgressQuery = $db->prepare("
                SELECT p.id, p.title, u.name as studentName,
                       COUNT(t.id) as total_tasks,
                       SUM(CASE WHEN t.status IN ('done', 'Concluído') THEN 1 ELSE 0 END) as completed_tasks
                FROM projects p
                LEFT JOIN users u ON p.studentId = u.id
                LEFT JOIN tasks t ON p.id = t.projectId
                WHERE p.advisorId = ? AND p.archived = 0
                GROUP BY p.id
            ");
            $projectsProgressQuery->execute([$advisorId]);
            $projectsProgress = $projectsProgressQuery->fetchAll(\PDO::FETCH_ASSOC);

            $stats = [
                'totalUsers' => 0,
                'activeProjects' => $activeProjects,
                'totalCourses' => 0,
                'totalMentoring' => $totalMentoring,
                'taskStats' => [
                    'completed' => $completedTasks,
                    'pending' => $pendingTasks
                ],
                'projectsByStatus' => $projectsByStatus,
                'projectsProgress' => $projectsProgress
            ];
        } else {
            // Admin Stats (Global)
            $totalUsers = (int) $db->query("SELECT COUNT(*) FROM users")->fetchColumn();
            $activeProjects = (int) $db->query("SELECT COUNT(*) FROM projects WHERE status != 'Concluído' AND archived = 0")->fetchColumn();
            $totalCourses = (int) $db->query("SELECT COUNT(*) FROM courses")->fetchColumn();

            $completedTasks = (int) $db->query("SELECT COUNT(*) FROM tasks t JOIN projects p ON t.projectId = p.id WHERE t.status IN ('done', 'Concluído') AND p.archived = 0")->fetchColumn();
            $pendingTasks = (int) $db->query("SELECT COUNT(*) FROM tasks t JOIN projects p ON t.projectId = p.id WHERE t.status IN ('todo', 'doing', 'Em Curso', 'Pendente') AND p.archived = 0")->fetchColumn();

            $projectsByStatus = $db->query("SELECT status, COUNT(*) as count FROM projects WHERE archived = 0 GROUP BY status")->fetchAll(\PDO::FETCH_ASSOC);

            $projectsProgress = $db->query("
                SELECT p.id, p.title, u.name as studentName,
                       COUNT(t.id) as total_tasks,
                       SUM(CASE WHEN t.status IN ('done', 'Concluído') THEN 1 ELSE 0 END) as completed_tasks
                FROM projects p
                LEFT JOIN users u ON p.studentId = u.id
                LEFT JOIN tasks t ON p.id = t.projectId
                WHERE p.archived = 0
                GROUP BY p.id
            ")->fetchAll(\PDO::FETCH_ASSOC);

            $stats = [
                'totalUsers' => $totalUsers,
                'activeProjects' => $activeProjects,
                'totalCourses' => $totalCourses,
                'totalMentoring' => 0,
                'taskStats' => [
                    'completed' => $completedTasks,
                    'pending' => $pendingTasks
                ],
                'projectsByStatus' => $projectsByStatus,
                'projectsProgress' => $projectsProgress
            ];
        }

        $jsonData = json_encode($stats);
        
        $cacheDir = dirname($cacheFile);
        if (!is_dir($cacheDir)) {
            mkdir($cacheDir, 0777, true);
        }
        file_put_contents($cacheFile, $jsonData);

        echo $jsonData;
    }


    public function logout()
    {
        if (isset($_SESSION['user'])) {
            $user = $_SESSION['user'];
            $logModel = new \App\Models\Log();
            $logModel->add($user['id'], 'LOGOUT', "Utilizador encerrou a sessão. IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'desconhecido'));
        }
        session_unset();
        session_destroy();
        // Destruir o cookie de sessão no browser para evitar reutilização
        if (isset($_COOKIE[session_name()])) {
            setcookie(session_name(), '', time() - 3600, '/');
        }
        $this->redirect('login');
    }
}
