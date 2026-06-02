<?php

/**
 * ============================================================
 * SGPT - CSRF.php
 * ============================================================
 * Proteção contra ataques CSRF (Cross-Site Request Forgery).
 *
 * O que é CSRF?
 *   Um ataque onde um site malicioso força o browser do
 *   utilizador autenticado a fazer pedidos não desejados
 *   à nossa aplicação (ex: apagar dados, transferir fundos).
 *
 * Como funciona a proteção:
 *   1. token()  → Gera um token aleatório de 64 caracteres
 *                 e guarda-o na sessão. Cada utilizador tem
 *                 o seu próprio token único por sessão.
 *   2. verify() → Em pedidos POST/PUT/DELETE, verifica se
 *                 o token enviado pelo formulário ou cabeçalho
 *                 corresponde ao token da sessão.
 *
 * O token é enviado de duas formas pelo frontend:
 *   - Campo oculto no formulário: _token=<valor>
 *   - Cabeçalho HTTP: X-CSRF-TOKEN: <valor>
 *
 * hash_equals() previne timing attacks na comparação.
 * ============================================================
 */

namespace App\Core;

class CSRF
{
    /**
     * Retorna (e cria se necessário) o token CSRF da sessão atual.
     *
     * bin2hex(random_bytes(32)) gera 64 caracteres hexadecimais
     * criptograficamente seguros. Este token é único por sessão.
     *
     * Uso nas views:
     *   <input type="hidden" name="_token" value="<?= CSRF::token() ?>">
     * Ou em JS:
     *   headers: { 'X-CSRF-TOKEN': window._csrfToken }
     *
     * @return string Token CSRF hexadecimal de 64 caracteres
     */
    public static function token(): string
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        // Criar token apenas se ainda não existir na sessão
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    /**
     * Verifica o token CSRF num pedido de mutação (POST/PUT/DELETE).
     * Deve ser chamado no início de qualquer endpoint que modifique dados.
     *
     * Procura o token em (por ordem de prioridade):
     *   1. $_POST['_token']            → formulários HTML
     *   2. Header HTTP_X_CSRF_TOKEN    → pedidos AJAX/Fetch API
     *
     * Se o token for inválido ou ausente:
     *   - API (/api/*)  → responde HTTP 419 com JSON de erro
     *   - Web           → mostra mensagem de erro e interrompe
     *
     * HTTP 419 é convencionalmente "Page Expired" (token inválido).
     */
    public static function verify(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Tentar obter o token do POST ou do cabeçalho HTTP
        $token = $_POST['_token']
            ?? $_SERVER['HTTP_X_CSRF_TOKEN']
            ?? '';

        // hash_equals() usa comparação de tempo constante para prevenir
        // ataques de temporização (timing attacks)
        if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
            http_response_code(419);
            if (str_contains($_SERVER['REQUEST_URI'] ?? '', '/api/')) {
                header('Content-Type: application/json');
                echo json_encode(['error' => 'Token CSRF inválido']);
            } else {
                die('Token CSRF inválido. Por favor volte atrás e recarregue a página.');
            }
            exit;
        }
    }
}
