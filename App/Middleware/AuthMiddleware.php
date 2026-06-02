<?php

/**
 * ============================================================
 * SGPT - AuthMiddleware.php
 * ============================================================
 * Middleware de autenticação e autorização por papel (role).
 *
 * Responsabilidades:
 *   - Verificar se o utilizador tem uma sessão ativa
 *   - Atualizar o campo last_activity no banco a cada 5 min
 *   - Verificar se o utilizador tem o papel necessário
 *   - Redirecionar ou responder com JSON conforme o contexto
 *
 * Diferença entre check() e requireRole():
 *   check()         → Apenas verifica autenticação (qualquer role)
 *   requireRole()   → Verifica autenticação + role específico
 *
 * Nota sobre getBasePath():
 *   Suporta instalações em subdiretórios (ex: /sgpt3/ no XAMPP).
 *   Evita redirecionamentos para '/' que ignorariam o subfolder.
 * ============================================================
 */

namespace App\Middleware;

class AuthMiddleware
{
    /**
     * Determina o caminho base da aplicação de forma dinâmica.
     *
     * Problema resolvido: Em XAMPP, a app pode estar em /sgpt3/.
     * Um redirect para '/login' iria para a raiz do servidor,
     * não para '/sgpt3/login'. Este método obtém o diretório
     * correto a partir de SCRIPT_NAME.
     *
     * Exemplos:
     *   SCRIPT_NAME = '/sgpt3/index.php' → basePath = '/sgpt3'
     *   SCRIPT_NAME = '/index.php'       → basePath = ''
     *
     * @return string Caminho base sem barra final (ex: '/sgpt3' ou '')
     */
    private static function getBasePath(): string
    {
        // SCRIPT_NAME tem o caminho completo até index.php
        $scriptName = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
        $basePath   = rtrim(dirname($scriptName), '/\\');
        // dirname('/index.php') retorna '/' em Linux — normalizar para ''
        return ($basePath === '/' || $basePath === '\\') ? '' : $basePath;
    }

    /**
     * Verifica se o utilizador está autenticado (tem sessão ativa).
     *
     * Adicionalmente, atualiza o campo last_activity na tabela users
     * a cada 5 minutos para não sobrecarregar a base de dados com
     * uma query por cada pedido HTTP.
     *
     * Se NÃO autenticado:
     *   - API (/api/*) → HTTP 401 + JSON {'error': 'Não autenticado'}
     *   - Web          → Redireciona para /login
     */
    public static function check(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Timeout absoluto de sessão após 8 horas (28800 segundos)
        if (isset($_SESSION['login_time']) && (time() - $_SESSION['login_time']) > 28800) {
            session_unset();
            session_destroy();
            if (isset($_COOKIE[session_name()])) {
                setcookie(session_name(), '', time() - 3600, '/');
            }
            http_response_code(401);
            if (str_contains($_SERVER['REQUEST_URI'] ?? '', '/api/')) {
                header('Content-Type: application/json');
                echo json_encode(['error' => 'Sessão expirada. Por favor inicie sessão novamente.']);
            } else {
                header('Location: ' . self::getBasePath() . '/login?error=expired');
            }
            exit;
        }

        if (!isset($_SESSION['user'])) {
            http_response_code(401);
            if (str_contains($_SERVER['REQUEST_URI'] ?? '', '/api/')) {
                header('Content-Type: application/json');
                echo json_encode(['error' => 'Não autenticado']);
            } else {
                // Usar caminho base dinâmico para suporte a subdiretórios
                header('Location: ' . self::getBasePath() . '/login');
            }
            exit;
        }

        // Atualizar last_activity no máximo a cada 5 minutos (300 segundos)
        // Evita uma query à BD em cada pedido HTTP
        $now = time();
        if (!isset($_SESSION['last_activity_update']) || ($now - $_SESSION['last_activity_update']) > 300) {
            try {
                $db   = \App\Core\Database::getInstance()->getConnection();
                $stmt = $db->prepare("UPDATE users SET last_activity = NOW() WHERE id = ?");
                $stmt->execute([$_SESSION['user']['id']]);
                // Guardar o timestamp da última atualização para o throttle
                $_SESSION['last_activity_update'] = $now;
            } catch (\Exception $e) {
                // Falha silenciosa — não bloquear o pedido por erro de log
                // O utilizador continua autenticado mesmo se este update falhar
            }
        }
    }

    /**
     * Verifica autenticação E papel (role) do utilizador.
     *
     * Aceita múltiplos roles como argumentos variádicos:
     *   AuthMiddleware::requireRole('admin', 'professor')
     *   → Permite acesso a admins e professores
     *
     * Se NÃO tiver o role necessário:
     *   - API → HTTP 403 + JSON {'error': 'Acesso negado'}
     *   - Web → Redireciona para /inicio?error=restricted
     *
     * @param string ...$roles Um ou mais roles permitidos
     */
    public static function requireRole(string ...$roles): void
    {
        // Primeiro verificar se está autenticado
        self::check();

        $userRole = $_SESSION['user']['role'] ?? null;

        // Verificar se o role do utilizador está na lista de roles permitidos
        if (!$userRole || !in_array($userRole, $roles)) {
            http_response_code(403);
            if (str_contains($_SERVER['REQUEST_URI'] ?? '', '/api/')) {
                header('Content-Type: application/json');
                echo json_encode(['error' => 'Acesso negado']);
            } else {
                header('Location: ' . self::getBasePath() . '/inicio?error=restricted');
            }
            exit;
        }
    }
}
