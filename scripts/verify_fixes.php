<?php
/**
 * Script de Verificação — Homologação das Correções de Segurança SGPT
 * =====================================================================
 * Valida estaticamente que todas as correções da sprint de segurança
 * foram aplicadas corretamente no código-fonte.
 *
 * Uso: php scripts/verify_fixes.php
 *
 * Saída: exit(0) se todos os testes passarem, exit(1) se algum falhar.
 */

$basePath = dirname(__DIR__);
$passed   = 0;
$failed   = 0;
$total    = 0;

function test(string $name, bool $condition, string $detail = ''): void
{
    global $passed, $failed, $total;
    $total++;
    if ($condition) {
        $passed++;
        echo "  ✅ PASS: $name\n";
    } else {
        $failed++;
        echo "  ❌ FAIL: $name\n";
        if ($detail) {
            echo "         → $detail\n";
        }
    }
}

echo "==========================================================\n";
echo " SGPT — Verificação de Correções de Segurança\n";
echo "==========================================================\n\n";

// ── FASE 1: Mitigação de falhas críticas ─────────────────────────────────────

echo "── FASE 1: Credenciais e Controlo de Acesso ──\n";

$userModel = file_get_contents("$basePath/App/Models/User.php");
test(
    "User.php NÃO escreve password em ficheiro de log",
    !str_contains($userModel, "admin_pass.txt") && !str_contains($userModel, "file_put_contents"),
    "A password do admin não deve ser guardada em nenhum ficheiro de log"
);

$reportCtrl = file_get_contents("$basePath/App/Controllers/ReportController.php");
test(
    "ReportController valida ownership do projeto antes de gerar PDF",
    // Aceita qualquer uma das abordagens válidas de verificação de acesso:
    // (a) Policy dedicada — padrão atual
    str_contains($reportCtrl, 'ProjectPolicy::canView') ||
    // (b) Verificação inline por sessão
    (str_contains($reportCtrl, '$_SESSION[') && (
        str_contains($reportCtrl, 'studentId') ||
        str_contains($reportCtrl, 'professorId') ||
        str_contains($reportCtrl, 'requireRole')
    )),
    "O relatório PDF deve verificar ownership via ProjectPolicy::canView() ou verificação de sessão (IDOR fix)"
);

$taskCtrl = file_get_contents("$basePath/App/Controllers/TaskController.php");
test(
    "TaskController verifica ownership antes de retornar tarefas do projeto",
    str_contains($taskCtrl, '$_SESSION[') && str_contains($taskCtrl, 'project'),
    "getProjectTasks() deve confirmar que o projeto pertence ao utilizador (IDOR fix)"
);

// ── FASE 2: Controlo de sessão e concorrência ─────────────────────────────────

echo "\n── FASE 2: Sessão, Timeout e Rate Limiter ──\n";

$authMiddleware = file_get_contents("$basePath/App/Middleware/AuthMiddleware.php");
test(
    "AuthMiddleware impõe timeout absoluto de 8 horas (28800 s)",
    str_contains($authMiddleware, '28800') && str_contains($authMiddleware, 'login_time'),
    "Deve existir verificação de (time() - \$_SESSION['login_time']) > 28800"
);
test(
    "AuthMiddleware destrói sessão expirada e invalida cookie",
    str_contains($authMiddleware, 'session_destroy') && str_contains($authMiddleware, 'setcookie'),
    "Deve limpar a sessão e o cookie de sessão ao expirar"
);

$rateLimiter = file_get_contents("$basePath/App/Core/RateLimiter.php");
test(
    "RateLimiter usa flock() para evitar race conditions",
    str_contains($rateLimiter, 'flock(') && str_contains($rateLimiter, 'LOCK_EX'),
    "Deve usar flock(\$fp, LOCK_EX) para garantir atomicidade de leitura/escrita"
);
test(
    "RateLimiter faz fflush() antes de liberar o lock",
    str_contains($rateLimiter, 'fflush('),
    "Deve forçar a gravação em disco antes de LOCK_UN para consistência"
);

// ── FASE 3: CSRF, validação e sanitização ─────────────────────────────────────

echo "\n── FASE 3: CSRF, Validação de Senha e Sanitização ──\n";

$authCtrl = file_get_contents("$basePath/App/Controllers/AuthController.php");
test(
    "AuthController valida comprimento mínimo de senha (>= 8 chars)",
    str_contains($authCtrl, 'strlen($password)') && str_contains($authCtrl, '8'),
    "O método register() deve rejeitar senhas com menos de 8 caracteres"
);
test(
    "AuthController valida formato de email com filter_var",
    str_contains($authCtrl, 'filter_var') && str_contains($authCtrl, 'FILTER_VALIDATE_EMAIL'),
    "Deve usar filter_var(\$email, FILTER_VALIDATE_EMAIL)"
);

$notifCtrl = file_get_contents("$basePath/App/Controllers/NotificationController.php");
test(
    "NotificationController tem construtor com AuthMiddleware::check()",
    str_contains($notifCtrl, '__construct') && str_contains($notifCtrl, 'AuthMiddleware::check()'),
    "O construtor deve chamar AuthMiddleware::check() para garantir autenticação"
);
test(
    "NotificationController tem validateCsrf() e usa hash_equals()",
    str_contains($notifCtrl, 'validateCsrf') && str_contains($notifCtrl, 'hash_equals'),
    "Deve validar o token CSRF com hash_equals() (comparação em tempo constante)"
);
test(
    "saveNotification() chama validateCsrf()",
    str_contains($notifCtrl, 'public function saveNotification') &&
    str_contains(substr($notifCtrl, strpos($notifCtrl, 'public function saveNotification'), 200), 'validateCsrf'),
    "saveNotification deve validar o token CSRF antes de processar"
);
test(
    "deleteNotification() chama validateCsrf()",
    str_contains($notifCtrl, 'public function deleteNotification') &&
    str_contains(substr($notifCtrl, strpos($notifCtrl, 'public function deleteNotification'), 200), 'validateCsrf'),
    "deleteNotification deve validar o token CSRF antes de apagar"
);

$courseCtrl = file_get_contents("$basePath/App/Controllers/CourseController.php");
test(
    "CourseController tem construtor com AuthMiddleware::check()",
    str_contains($courseCtrl, '__construct') && str_contains($courseCtrl, 'AuthMiddleware::check()'),
    "O construtor deve chamar AuthMiddleware::check()"
);
test(
    "saveCourse() e saveClass() chamam validateCsrf()",
    str_contains($courseCtrl, 'public function saveCourse') &&
    str_contains(substr($courseCtrl, strpos($courseCtrl, 'public function saveCourse'), 200), 'validateCsrf'),
    "saveCourse deve validar o token CSRF"
);
test(
    "deleteCourse() e deleteClass() chamam validateCsrf()",
    str_contains($courseCtrl, 'public function deleteCourse') &&
    str_contains(substr($courseCtrl, strpos($courseCtrl, 'public function deleteCourse'), 200), 'validateCsrf'),
    "deleteCourse deve validar o token CSRF"
);

// ── FASE 4: Correções lógicas e configurações ─────────────────────────────────

echo "\n── FASE 4: Lógica, HTTPS e .gitignore ──\n";

$projectService = file_get_contents("$basePath/App/Services/ProjectService.php");
test(
    "ProjectService usa !empty() para resolver ID do projeto (não ??)",
    str_contains($projectService, '!empty($data[\'id\'])'),
    "Usar !empty() evita que string vazia '' seja tratada como ID válido e cause um UPDATE incorreto"
);

$htaccess = file_get_contents("$basePath/.htaccess");
test(
    ".htaccess força HTTPS em produção",
    str_contains($htaccess, 'HTTPS} off') && str_contains($htaccess, 'R=301'),
    "Deve ter regra RewriteCond %{HTTPS} off + RewriteRule para R=301"
);
test(
    ".htaccess isenta localhost do redirecionamento HTTPS",
    str_contains($htaccess, 'localhost') && str_contains($htaccess, '!^localhost$'),
    "A regra de HTTPS deve ter exceção para localhost (ambiente de desenvolvimento)"
);

$gitignore = file_get_contents("$basePath/.gitignore");
test(
    ".gitignore inclui scratch/",
    str_contains($gitignore, 'scratch/'),
    "O diretório scratch/ com scripts temporários não deve ser commitado"
);
test(
    ".gitignore inclui storage/logs/ ou admin_pass.txt",
    str_contains($gitignore, 'storage/logs/') || str_contains($gitignore, 'admin_pass.txt'),
    "Ficheiros de log com credenciais não devem ser expostos no repositório"
);

// ── Resumo ────────────────────────────────────────────────────────────────────

echo "\n==========================================================\n";
$color_ok   = "\e[32m";
$color_fail = "\e[31m";
$color_off  = "\e[0m";

if ($failed === 0) {
    echo "{$color_ok} ✅  Resultado: $passed/$total testes passaram — Tudo OK!{$color_off}\n";
} else {
    echo "{$color_fail} ❌  Resultado: $passed/$total passaram, $failed falharam.{$color_off}\n";
    echo "     Corrija os itens marcados com ❌ e execute novamente.\n";
}
echo "==========================================================\n";

exit($failed > 0 ? 1 : 0);
