<?php
namespace App\Controllers;

use App\Models\User;
use App\Middleware\AuthMiddleware;

class UserController
{
    public function __construct()
    {
        header('Content-Type: application/json');
        AuthMiddleware::check();
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            \App\Core\CSRF::verify();
        }
    }

    public function listUsers()
    {
        AuthMiddleware::requireRole('admin', 'professor');
        $userModel = new User();
        echo json_encode($userModel->getAll(false));
    }

    public function saveUser()
    {
        AuthMiddleware::requireRole('admin');
        $data = json_decode(file_get_contents('php://input'), true);
        if (!$data) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Dados inválidos']);
            return;
        }

        $userModel = new User();
        
        if (isset($data['role']) && !in_array($data['role'], ['admin', 'professor', 'estudante'])) {
            echo json_encode(['success' => false, 'message' => 'Papel (role) inválido']);
            return;
        }

        $existingEmail = $userModel->findByEmail($data['email']);
        if ($existingEmail && (!isset($data['id']) || $existingEmail['id'] != $data['id'])) {
            echo json_encode(['success' => false, 'message' => 'Este email já está presente no sistema']);
            return;
        }

        if (!empty($data['student_number'])) {
            $existingStudent = $userModel->findByStudentNumber($data['student_number']);
            if ($existingStudent && (!isset($data['id']) || $existingStudent['id'] != $data['id'])) {
                echo json_encode(['success' => false, 'message' => 'Este número de estudante já está presente no sistema']);
                return;
            }
        }

        $result = $userModel->save($data);

        if ($result && (!isset($data['id']) || !$data['id'])) {
            \App\Services\NotificationService::notifyAdmins(
                "Novo Utilizador Cadastrado",
                "O utilizador " . $data['name'] . " (" . $data['role'] . ") foi cadastrado no sistema por " . $_SESSION['user']['name'] . ".",
                'info'
            );
        }

        echo json_encode(['success' => $result]);
    }

    public function approveUser()
    {
        AuthMiddleware::requireRole('admin');
        $data = json_decode(file_get_contents('php://input'), true);
        if (!$data || !isset($data['id'])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'ID de utilizador necessário']);
            return;
        }

        $userModel = new User();
        $user = $userModel->findById($data['id']);

        if (!$user) {
            echo json_encode(['success' => false, 'message' => 'Utilizador não encontrado']);
            return;
        }

        $query = "UPDATE users SET status = 1 WHERE id = :id";
        $stmt = $userModel->db->prepare($query);
        $result = $stmt->execute(['id' => $data['id']]);

        if ($result) {
            \App\Services\NotificationService::dispatch(
                $data['id'],
                'Conta Autorizada',
                'A sua conta foi autorizada pelo administrador. Já pode utilizar o sistema.',
                'success',
                'low',
                true
            );
        }

        echo json_encode(['success' => $result]);
    }

    public function deleteUser()
    {
        AuthMiddleware::requireRole('admin');
        $data = json_decode(file_get_contents('php://input'), true);
        if (!$data || empty($data['id'])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'ID do utilizador é obrigatório']);
            return;
        }
        // Prevent self-deletion
        if ($data['id'] == $_SESSION['user']['id']) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Não pode eliminar a sua própria conta']);
            return;
        }
        $userModel = new User();
        echo json_encode(['success' => $userModel->delete($data['id'])]);
    }

    /**
     * Alterna o estado de bloqueio de um utilizador (blocked = !blocked).
     * Endpoint dedicado: apenas requer o ID do utilizador.
     * Não exige name/email, evitando o bug de UPDATE incompleto.
     */
    public function blockUser()
    {
        AuthMiddleware::requireRole('admin');
        $data = json_decode(file_get_contents('php://input'), true);

        if (!$data || empty($data['id'])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'ID do utilizador é obrigatório']);
            return;
        }

        // Impedir bloqueio da própria conta
        if ($data['id'] == $_SESSION['user']['id']) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Não pode bloquear a sua própria conta']);
            return;
        }

        $userModel = new User();
        $result = $userModel->toggleBlock((int)$data['id']);

        if ($result === false) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Utilizador não encontrado']);
            return;
        }

        // Notificar o utilizador bloqueado/desbloqueado
        $action = $result['blocked'] ? 'bloqueada' : 'reativada';
        \App\Services\NotificationService::dispatch(
            $data['id'],
            $result['blocked'] ? 'Conta Bloqueada' : 'Conta Reativada',
            "A sua conta foi {$action} pelo administrador.",
            $result['blocked'] ? 'warning' : 'success',
            'high',
            true
        );

        echo json_encode(['success' => true, 'blocked' => $result['blocked']]);
    }

    public function saveProfile()
    {
        $data = json_decode(file_get_contents('php://input'), true);
        if (!$data) {
            echo json_encode(['success' => false]);
            return;
        }

        $currentUserId = $_SESSION['user']['id'];

        if (isset($data['id']) && $data['id'] != $currentUserId) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Sem permissão para editar outro utilizador']);
            return;
        }

        $data['id'] = $currentUserId;
        unset($data['role'], $data['blocked'], $data['status'], $data['student_number']);

        $userModel = new User();
        
        $existingEmail = $userModel->findByEmail($data['email']);
        if ($existingEmail && $existingEmail['id'] != $currentUserId) {
            echo json_encode(['success' => false, 'message' => 'Este email já está presente no sistema']);
            return;
        }

        $success = $userModel->saveProfile($data);

        if ($success) {
            $updatedUser = $userModel->findById($currentUserId);
            unset($updatedUser['password']);
            $_SESSION['user'] = $updatedUser;
        }

        echo json_encode(['success' => $success]);
    }
}
