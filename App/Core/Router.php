<?php

/**
 * ============================================================
 * SGPT - Router.php
 * ============================================================
 * Classe responsável pelo roteamento de pedidos HTTP.
 *
 * Como funciona:
 *   1. As rotas são registadas em routes/web.php e routes/api.php
 *      usando $router->add('url', 'Controller@metodo', ['middleware'])
 *   2. index.php extrai o parâmetro ?url= e chama $router->dispatch($url)
 *   3. O Router verifica os middlewares (autenticação/autorização)
 *      e depois instancia o Controller e chama o método correspondente.
 *
 * Middlewares suportados:
 *   - 'auth'       → Requer sessão ativa (qualquer utilizador autenticado)
 *   - 'admin'      → Requer role = 'admin'
 *   - 'professor'  → Requer role = 'professor' (ou 'admin')
 *   - 'estudante'  → Requer role = 'estudante' (ou 'admin')
 * ============================================================
 */

namespace App\Core;

class Router
{
    /** @var array Tabela de rotas: ['url' => ['handler' => ..., 'middleware' => [...]]] */
    protected $routes = [];

    /** @var array Reservado para futura expansão de middlewares em cadeia */
    protected $middleware = [];

    /**
     * Regista uma rota no router.
     *
     * @param string $path       URL relativa (ex: 'api/library/upload')
     * @param string $controller Handler no formato 'Controller@método'
     * @param array  $middleware Lista de chaves de middleware a aplicar
     */
    public function add($path, $controller, $middleware = [])
    {
        $this->routes[$path] = [
            'handler'    => $controller,
            'middleware' => $middleware
        ];
    }

    /**
     * Despacha a URL atual para o Controller correto.
     * Chamado uma única vez a partir de index.php.
     *
     * Fluxo:
     *   1. Normaliza a URL (remove slashes iniciais/finais)
     *   2. Encontra a rota correspondente
     *   3. Executa os middlewares de proteção
     *   4. Instancia o Controller e chama o método
     *   5. Se não encontrar rota → 404
     *
     * @param string $url URL extraída do parâmetro GET 'url'
     */
    public function dispatch($url)
    {
        // Normalizar: remover slashes no início e no fim
        $url = trim($url, '/');

        // URL vazia → página inicial
        if (empty($url)) {
            $url = 'inicio';
        }

        if (array_key_exists($url, $this->routes)) {
            $route      = $this->routes[$url];
            $handler    = $route['handler'];
            $middlewares = $route['middleware'];

            // Executar cada middleware de proteção em sequência
            // Se algum falhar, o middleware chama exit() e interrompe o fluxo
            foreach ($middlewares as $mw) {
                $this->runMiddleware($mw);
            }

            // Separar "NomeController" de "nomeMetodo"
            list($controllerName, $method) = explode('@', $handler);

            // Construir o nome completo da classe com namespace
            $controllerClass = "App\\Controllers\\" . $controllerName;

            if (class_exists($controllerClass)) {
                $controller = new $controllerClass();
                if (method_exists($controller, $method)) {
                    $controller->$method();
                    return;
                }
            }
        }

        // Nenhuma rota correspondente → retornar 404
        http_response_code(404);
        require __DIR__ . '/../../views/404.php';
    }

    /**
     * Executa a lógica de um middleware pelo seu identificador.
     *
     * Middleware 'auth':
     *   → Verifica apenas se existe uma sessão ativa ($_SESSION['user'])
     *
     * Middleware 'admin' / 'professor' / 'estudante':
     *   → Verifica sessão E role do utilizador
     *   → Admin tem acesso a qualquer rota protegida por role
     *
     * Em pedidos API (/api/): responde com JSON 401/403
     * Em pedidos Web: redireciona para login ou início
     *
     * @param string $key Identificador do middleware
     */
    protected function runMiddleware($key)
    {
        $isApi = $this->isApiRequest();

        if ($key === 'auth') {
            // Middleware genérico: apenas verifica se há sessão
            if (!isset($_SESSION['user'])) {
                if ($isApi) {
                    http_response_code(401);
                    echo json_encode(['success' => false, 'message' => 'Não autorizado']);
                    exit;
                }
                header('Location: login');
                exit;
            }
        } else {
            // Middleware de role específico
            $allowedRoles = ['admin', 'professor', 'estudante'];
            if (in_array($key, $allowedRoles)) {
                if (!isset($_SESSION['user'])) {
                    if ($isApi) {
                        http_response_code(401);
                        echo json_encode(['success' => false, 'message' => 'Não autorizado']);
                        exit;
                    }
                    header('Location: login');
                    exit;
                }

                $userRole = $_SESSION['user']['role'];
                // Admin tem acesso a tudo; outros roles devem coincidir com a chave
                if ($userRole !== 'admin' && $userRole !== $key) {
                    if ($isApi) {
                        http_response_code(403);
                        echo json_encode(['success' => false, 'message' => 'Acesso negado']);
                        exit;
                    }
                    header('Location: inicio?error=restricted');
                    exit;
                }
            }
        }
    }

    /**
     * Deteta se o pedido atual é uma chamada à API.
     * Usado para devolver JSON em vez de redirecionar para HTML.
     *
     * @return bool
     */
    protected function isApiRequest()
    {
        return strpos($_SERVER['REQUEST_URI'], '/api/') !== false ||
            (isset($_GET['url']) && strpos($_GET['url'], 'api/') === 0);
    }
}
