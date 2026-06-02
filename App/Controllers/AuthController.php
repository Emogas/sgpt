<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\RateLimiter;
use App\Models\User;
use App\Services\NotificationService;

class AuthController extends Controller
{

    /**
     * Gere a autenticação do utilizador e a criação de sessão.
     * Responde com sucesso de login e URL de redirecionamento ou mensagem de erro.
     */
    public function login()
    {
        // Definir cabeçalho de resposta para JSON
        header('Content-Type: application/json');

        // Permitir apenas pedidos POST
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Método não permitido']);
            exit;
        }

        // Processar entrada JSON ou alternar para dados POST
        $input = json_decode(file_get_contents('php://input'), true);

        if (!$input) {
            $email = $_POST['email'] ?? '';
            $password = $_POST['password'] ?? '';
        } else {
            $email = $input['email'] ?? '';
            $password = $input['password'] ?? '';
        }

        if (empty($email) || empty($password)) {
            echo json_encode(['success' => false, 'message' => 'Email e senha são obrigatórios']);
            exit;
        }

        // Rate limiting: 5 attempts per 60 seconds per IP
        $clientIp = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        if (!RateLimiter::check('login', $clientIp, 5, 60)) {
            http_response_code(429);
            echo json_encode(['success' => false, 'message' => 'Demasiadas tentativas de login. Tente novamente em 60 segundos.']);
            exit;
        }

        $userModel = new User();
        $user = $userModel->findByCredentials($email, $password);

        if (!$user) {
            $logModel = new \App\Models\Log();
            $logModel->add(null, 'LOGIN_FAILED', "Tentativa de login falhada para o e-mail: $email. IP: $clientIp");
            echo json_encode(['success' => false, 'message' => 'Email ou senha incorretos']);
            exit;
        }

        if (!$user['status']) {
            $logModel = new \App\Models\Log();
            $logModel->add($user['id'], 'LOGIN_BLOCKED', "Tentativa de login falhada (conta inativa) para o e-mail: $email. IP: $clientIp");
            echo json_encode(['success' => false, 'message' => 'Conta inativa. Contacte o administrador']);
            exit;
        }

        if (isset($user['blocked']) && $user['blocked']) {
            $logModel = new \App\Models\Log();
            $logModel->add($user['id'], 'LOGIN_BLOCKED', "Tentativa de login falhada (conta bloqueada) para o e-mail: $email. IP: $clientIp");
            echo json_encode(['success' => false, 'message' => 'Conta bloqueada. Contacte o administrador']);
            exit;
        }

        unset($user['password']);
        unset($user['biNumber']); // Não guardar dados sensíveis de identidade na sessão (RGPD)

        // Load permissions
        $user['permissions'] = $userModel->getPermissions($user['id']);

        session_regenerate_id(true);
        $_SESSION['user'] = $user;
        $_SESSION['login_time'] = time();

        $logModel = new \App\Models\Log();
        $logModel->add($user['id'], 'LOGIN', "Utilizador iniciou sessão com sucesso. Perfil: " . $user['role'] . ". IP: $clientIp");

        $targetUrl = match ($user['role']) {
            'admin' => 'admin',
            'professor' => 'professor',
            'estudante' => 'estudante',

            default => 'inicio'
        };

        echo json_encode([
            'success' => true,
            'message' => 'Login realizado com sucesso',
            'user' => $user,
            'redirect' => $targetUrl
        ]);
        exit;
    }

    /**
     * Gere o registo de novos utilizadores.
     * Valida os dados de entrada, verifica se o email já existe e cria o utilizador na base de dados.
     */
    public function register()
    {
        // Definir cabeçalho de resposta para JSON
        header('Content-Type: application/json');

        // Permitir apenas pedidos POST
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Método não permitido']);
            exit;
        }

        // Processar entrada JSON ou alternar para dados POST

        $input = json_decode(file_get_contents('php://input'), true);

        if (!$input) {
            $name = $_POST['name'] ?? '';
            $email = $_POST['email'] ?? '';
            $password = $_POST['password'] ?? '';
            $role = $_POST['role'] ?? 'estudante';
        } else {
            $name = $input['name'] ?? '';
            $email = $input['email'] ?? '';
            $password = $input['password'] ?? '';
            $role = $input['role'] ?? 'estudante';
        }

        if (!in_array($role, ['estudante', 'professor'])) {
            $role = 'estudante';
        }

        if (empty($name) || empty($email) || empty($password)) {
            echo json_encode(['success' => false, 'message' => 'Todos os campos são obrigatórios']);
            exit;
        }

        // Validate email format
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['success' => false, 'message' => 'Formato de email inválido']);
            exit;
        }

        // Validar comprimento mínimo da senha (mínimo 8 caracteres)
        if (strlen($password) < 8) {
            echo json_encode(['success' => false, 'message' => 'A senha deve ter pelo menos 8 caracteres']);
            exit;
        }

        $userModel = new User();

        // Check if email already exists
        if ($userModel->findByEmail($email)) {
            echo json_encode(['success' => false, 'message' => 'Este email já está presente no sistema']);
            exit;
        }

        // Check if student number already exists
        $studentNumber = $input['student_number'] ?? $_POST['student_number'] ?? null;
        if ($studentNumber && $userModel->findByStudentNumber($studentNumber)) {
            echo json_encode(['success' => false, 'message' => 'Este número de estudante já está presente no sistema']);
            exit;
        }

        // Create user
        $roleLabel = match ($role) {
            'admin' => 'Administrador',
            'professor' => 'Professor',
            default => 'Estudante'
        };

        $statusActive = ($role === 'estudante' ? 0 : 1);
        $statusText = $statusActive ? 'ativa' : 'pendente de aprovação pelo administrador';
        $userMessage = $statusActive 
            ? 'Registo realizado com sucesso! Já pode aceder ao sistema.' 
            : 'Registo realizado com sucesso! A sua conta está pendente de aprovação pelo administrador.';

        $userData = [
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'role' => $role,
            'status' => $statusActive, // Students need approval
            'student_number' => $input['student_number'] ?? null,
            'cursoId' => $input['cursoId'] ?? null,
            'turmaId' => $input['turmaId'] ?? null
        ];

        $success = $userModel->create($userData);

        if ($success) {
            // Notify Admins about the new registration
            NotificationService::notifyAdmins(
                "Novo Cadastro de $roleLabel",
                "O utilizador $name ($roleLabel) se cadastrou com sucesso e a conta está $statusText.",
                'info'
            );

            echo json_encode([
                'success' => true,
                'message' => $userMessage
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Erro ao realizar o registo. Tente novamente.'
            ]);
        }
        exit;
    }
}
