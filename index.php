<?php

/**
 * ============================================================
 * SGPT - index.php  (Ponto de Entrada da Aplicação)
 * ============================================================
 * Este é o ÚNICO ficheiro PHP público acedido pelo browser.
 * O .htaccess redireciona TODOS os pedidos para este ficheiro,
 * que depois despacha para o Controller correto via Router.
 *
 * Fluxo de um pedido HTTP:
 *   Browser → .htaccess → index.php → Router → Controller → View
 *
 * Responsabilidades deste ficheiro:
 *   1. Configurar a sessão PHP de forma segura
 *   2. Registar o autoloader de classes (PSR-4 simplificado)
 *   3. Instanciar o Router
 *   4. Carregar as rotas (web.php e api.php)
 *   5. Aplicar cabeçalhos de segurança HTTP
 *   6. Despachar o pedido para o Controller correto
 *
 * Parâmetro de routing:
 *   Todas as URLs são passadas como ?url=<caminho>
 *   Ex: /sgpt3/?url=api/library → LibraryController@list
 * ============================================================
 */

// ----------------------------------------------------------
// 1. CONFIGURAÇÃO SEGURA DE SESSÃO
// ----------------------------------------------------------
// HttpOnly: impede que JavaScript aceda ao cookie de sessão
// (protege contra roubo de sessão via XSS)
ini_set('session.cookie_httponly', 1);

// Secure: envia o cookie apenas sobre HTTPS (em produção)
ini_set('session.cookie_secure', isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 1 : 0);

// SameSite=Strict: bloqueia envio do cookie em pedidos cross-site
// (primeira linha de defesa contra CSRF)
ini_set('session.cookie_samesite', 'Strict');

// Strict mode: rejeita IDs de sessão fornecidos pelo utilizador
// (previne Session Fixation attacks)
ini_set('session.use_strict_mode', 1);

// Expiração de sessão após 1 hora de inatividade (3600 segundos)
ini_set('session.gc_maxlifetime', 3600);

session_start();

// ----------------------------------------------------------
// 2. AUTOLOADER DE CLASSES (PSR-4 Simplificado)
// ----------------------------------------------------------
// Converte nomes de classe com namespace em caminhos de ficheiro.
// Ex: App\Controllers\AuthController → App/Controllers/AuthController.php
spl_autoload_register(function ($class) {
    $prefix   = 'App\\';
    $base_dir = __DIR__ . '/App/';

    $len = strlen($prefix);
    // Ignorar classes que não pertencem ao namespace 'App\'
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    // Remover o prefixo 'App\' e converter '\' em '/'
    $relative_class = substr($class, $len);
    $file = $base_dir . str_replace('\\', '/', $relative_class) . '.php';

    if (file_exists($file)) {
        require $file;
    }
});

// ----------------------------------------------------------
// 3. INICIALIZAÇÃO DO ROUTER
// ----------------------------------------------------------
$router = new App\Core\Router();

// ----------------------------------------------------------
// 4. CARREGAMENTO DAS ROTAS
// ----------------------------------------------------------
// web.php  → Rotas de páginas HTML (admin, professor, estudante...)
// api.php  → Rotas de endpoints JSON (api/library, api/users...)
require_once __DIR__ . '/routes/web.php';
require_once __DIR__ . '/routes/api.php';

// ----------------------------------------------------------
// 5. CABEÇALHOS DE SEGURANÇA HTTP
// ----------------------------------------------------------
// Aplica X-Frame-Options, CSP, X-XSS-Protection, etc.
\App\Middleware\SecurityHeaders::apply();

// ----------------------------------------------------------
// 6. DESPACHO DO PEDIDO
// ----------------------------------------------------------
// Extrair a URL do parâmetro GET, com 'inicio' como padrão
$url = $_GET['url'] ?? 'inicio';

// O Router encontra a rota, executa middlewares e chama o Controller
$router->dispatch($url);
