<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Middleware\AuthMiddleware;
use App\Models\Course;
use App\Models\Classes;

class CourseController extends Controller
{
    /**
     * Garante autenticação em todos os endpoints e fornece proteção CSRF
     * para operações de escrita (save/delete).
     */
    public function __construct()
    {
        AuthMiddleware::check();
    }

    /**
     * Gera (ou recupera da sessão) o token CSRF.
     */
    public static function getCsrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    /**
     * Valida o token CSRF do pedido atual.
     * Aceita o token via header X-CSRF-Token ou campo csrf_token no body JSON / POST.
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

    public function listCourses()
    {
        $courseModel = new Course();
        echo json_encode($courseModel->getAll());
    }

    public function listClasses()
    {
        $classesModel = new Classes();
        echo json_encode($classesModel->getAll());
    }

    public function saveCourse()
    {
        AuthMiddleware::requireRole('admin');
        self::validateCsrf();
        $data = json_decode(file_get_contents('php://input'), true);
        $courseModel = new Course();
        echo json_encode(['success' => $courseModel->save($data)]);
    }

    public function saveClass()
    {
        AuthMiddleware::requireRole('admin');
        self::validateCsrf();
        $data = json_decode(file_get_contents('php://input'), true);
        $classesModel = new Classes();
        echo json_encode(['success' => $classesModel->save($data)]);
    }

    public function deleteCourse()
    {
        AuthMiddleware::requireRole('admin');
        self::validateCsrf();
        $data = json_decode(file_get_contents('php://input'), true);
        $courseModel = new Course();
        echo json_encode(['success' => $courseModel->delete($data['id'])]);
    }

    public function deleteClass()
    {
        AuthMiddleware::requireRole('admin');
        self::validateCsrf();
        $data = json_decode(file_get_contents('php://input'), true);
        $classesModel = new Classes();
        echo json_encode(['success' => $classesModel->delete($data['id'])]);
    }
}
