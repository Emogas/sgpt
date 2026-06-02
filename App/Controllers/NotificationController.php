<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Notification;
use App\Services\NotificationService;
use App\Middleware\AuthMiddleware;

class NotificationController extends Controller
{
    /**
     * Construtor: garante autenticação em todos os endpoints deste controller.
     * Os métodos públicos que alterem estado também validam o token CSRF.
     */
    public function __construct()
    {
        AuthMiddleware::check();
    }

    /**
     * Gera (ou recupera da sessão) o token CSRF da sessão atual.
     */
    public static function getCsrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    /**
     * Valida o token CSRF enviado no header X-CSRF-Token ou no corpo JSON.
     * Termina a execução com HTTP 403 se o token for inválido.
     */
    private static function validateCsrf(): void
    {
        $input = json_decode(file_get_contents('php://input'), true) ?? [];
        $token = $_SERVER['HTTP_X_CSRF_TOKEN']
            ?? $input['csrf_token']
            ?? $_POST['csrf_token']
            ?? '';

        if (!isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
            http_response_code(403);
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Token CSRF inválido']);
            exit;
        }
    }

    public function listNotifications()
    {
        $userId = $_SESSION['user']['id'];
        $type = $_GET['type'] ?? 'all';
        $notifications = NotificationService::getUserNotifications($userId, $type);
        echo json_encode($notifications);
    }

    public function saveNotification()
    {
        AuthMiddleware::requireRole('admin', 'professor');
        self::validateCsrf();
        $data = json_decode(file_get_contents('php://input'), true);
        if (isset($data['roles'])) {
            foreach ($data['roles'] as $role) {
                NotificationService::notifyByRole($role, $data['title'], $data['message'], $data['type'] ?? 'info');
            }
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => NotificationService::dispatch($data['userId'], $data['title'], $data['message'], $data['type'] ?? 'info')]);
        }
    }

    public function markNotificationAsRead()
    {
        self::validateCsrf();
        $data = json_decode(file_get_contents('php://input'), true);
        $notifModel = new Notification();
        
        // Verify owner
        $notif = $notifModel->getById($data['id']);
        if ($notif && $notif['userId'] == $_SESSION['user']['id']) {
            echo json_encode(['success' => NotificationService::markAsRead($data['id'])]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Notificação não encontrada']);
        }
    }

    public function markAllNotificationsRead()
    {
        self::validateCsrf();
        $userId = $_SESSION['user']['id'];
        $notifModel = new Notification();
        
        $db = $notifModel->db;
        $stmt = $db->prepare("UPDATE notifications SET is_read = 1 WHERE userId = ?");
        
        echo json_encode(['success' => $stmt->execute([$userId])]);
    }

    public function deleteNotification()
    {
        self::validateCsrf();
        $data = json_decode(file_get_contents('php://input'), true);
        $id = (int)($data['id'] ?? 0);

        if (!$id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'ID é obrigatório']);
            return;
        }

        $notifModel = new Notification();
        $notif = $notifModel->getById($id);

        if (!$notif) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Notificação não encontrada']);
            return;
        }

        // Apenas o próprio utilizador ou admin pode eliminar
        $user = $_SESSION['user'];
        if ($notif['userId'] != $user['id'] && $user['role'] !== 'admin') {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Sem permissão']);
            return;
        }

        $db = $notifModel->db;
        $stmt = $db->prepare("DELETE FROM notifications WHERE id = ?");
        echo json_encode(['success' => $stmt->execute([$id])]);
    }

    public function clearNotifications()
    {
        self::validateCsrf();
        $userId = $_SESSION['user']['id'];
        $notifModel = new Notification();
        $db = $notifModel->db;
        $stmt = $db->prepare("DELETE FROM notifications WHERE userId = ?");
        echo json_encode(['success' => $stmt->execute([$userId])]);
    }

    public function pruneNotifications()
    {
        AuthMiddleware::requireRole('admin');
        self::validateCsrf();
        $notifModel = new Notification();
        $deleted = $notifModel->pruneRead(30) + $notifModel->pruneOld(90);
        echo json_encode(['success' => true, 'deleted' => $deleted]);
    }
}
