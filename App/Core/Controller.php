<?php

/**
 * ============================================================
 * SGPT - Controller.php
 * ============================================================
 * Classe base de todos os Controllers da aplicação.
 *
 * Todos os Controllers estendem esta classe e herdam:
 *   - render()       → Renderizar uma view PHP
 *   - redirect()     → Redirecionar o browser
 *   - requireAuth()  → Forçar autenticação
 *   - requireRole()  → Forçar papel específico
 *   - isApiRequest() → Detetar se é chamada API ou Web
 *
 * Padrão MVC: os Controllers fazem a ponte entre as rotas
 * (Router), a lógica de negócio (Models/Services) e a
 * apresentação (Views).
 * ============================================================
 */

namespace App\Core;

class Controller
{
    /**
     * Renderiza um ficheiro de view PHP.
     *
     * O método injeta automaticamente os dados da sessão ($user)
     * e usa extract() para converter cada chave do array $data
     * numa variável local disponível na view.
     *
     * Exemplo:
     *   $this->render('admin', ['projectCount' => 5]);
     *   → Carrega views/admin.php com a variável $projectCount disponível
     *
     * @param string $view Nome do ficheiro sem a extensão .php (ex: 'admin')
     * @param array  $data Dados a injetar na view como variáveis locais
     */
    protected function render($view, $data = [])
    {
        // Adicionar o utilizador da sessão como variável $user na view
        if (!isset($data['user']) && isset($_SESSION['user'])) {
            $data['user'] = $_SESSION['user'];
        }

        // Converter array associativo em variáveis PHP locais
        // ['titulo' => 'Olá'] → variável $titulo = 'Olá' disponível na view
        extract($data);

        $viewPath = __DIR__ . '/../../views/' . $view . '.php';

        if (file_exists($viewPath)) {
            require $viewPath;
        } else {
            // Se a view não existir, mostrar página 404
            require __DIR__ . '/../../views/404.php';
        }
    }

    /**
     * Redireciona o browser para uma URL relativa.
     * Após o redirecionamento, a execução PHP é interrompida.
     *
     * @param string $url URL de destino (ex: 'login', 'inicio?error=1')
     */
    protected function redirect($url)
    {
        header('Location: ' . $url);
        exit;
    }

    /**
     * Verifica se o utilizador está autenticado (sessão ativa).
     *
     * Se NÃO estiver autenticado:
     *   - Pedidos API → responde com HTTP 401 + JSON de erro
     *   - Pedidos Web → redireciona para a página de login
     */
    protected function requireAuth()
    {
        if (!isset($_SESSION['user'])) {
            if ($this->isApiRequest()) {
                http_response_code(401);
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Não autorizado']);
                exit;
            }
            $this->redirect('login');
        }
    }

    /**
     * Verifica se o utilizador tem o papel (role) necessário.
     * Chama requireAuth() antes de verificar o papel.
     *
     * Nota: 'admin' tem acesso a qualquer role verificada.
     *
     * Se o utilizador NÃO tiver o role correto:
     *   - Pedidos API → responde com HTTP 403 + JSON de erro
     *   - Pedidos Web → redireciona para início com parâmetro de erro
     *
     * @param string $role Role requerida (ex: 'admin', 'professor')
     */
    protected function requireRole($role)
    {
        $this->requireAuth();
        $userRole = $_SESSION['user']['role'];

        // Admin tem acesso universal; outros roles devem coincidir
        if ($userRole !== 'admin' && $userRole !== $role) {
            if ($this->isApiRequest()) {
                http_response_code(403);
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Acesso negado']);
                exit;
            }
            $this->redirect('inicio?error=access_denied');
        }
    }

    /**
     * Deteta se o pedido atual é uma chamada API (JSON) ou uma
     * navegação Web (HTML).
     *
     * Usado para escolher entre responder com JSON ou redirecionar.
     *
     * @return bool true se for uma chamada de API
     */
    protected function isApiRequest()
    {
        return strpos($_SERVER['REQUEST_URI'], '/api/') !== false ||
            (isset($_GET['url']) && strpos($_GET['url'], 'api/') === 0);
    }
}
