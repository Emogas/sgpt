<?php
/**
 * SGPT - Script de Inicialização do Sistema
 * =====================================================
 * Execute este script UMA VEZ após instalar o banco de dados,
 * para garantir que existe pelo menos um utilizador administrador.
 *
 * Via linha de comando:
 *   php c:\xampp\htdocs\sgpt3\setup.php
 *
 * Via navegador:
 *   http://localhost/sgpt3/setup.php
 *
 * ATENÇÃO: Remova ou proteja este ficheiro após a configuração inicial.
 */

// Registar o autoloader de classes da aplicação
spl_autoload_register(function ($class) {
    $prefix  = 'App\\';
    $baseDir = __DIR__ . '/App/';

    if (strncmp($prefix, $class, strlen($prefix)) !== 0) {
        return;
    }

    $relativeClass = substr($class, strlen($prefix));
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

    if (file_exists($file)) {
        require $file;
    }
});

// Garantir que o diretório de logs existe
$logDir = __DIR__ . '/storage/logs';
if (!is_dir($logDir)) {
    mkdir($logDir, 0755, true);
}

$isCli = php_sapi_name() === 'cli';

if (!$isCli) {
    header('Content-Type: text/plain; charset=utf-8');
}

echo "=================================================\n";
echo " SGPT — Script de Inicialização do Sistema\n";
echo " Data: " . date('Y-m-d H:i:s') . "\n";
echo "=================================================\n\n";

try {
    $db = \App\Core\Database::getInstance()->getConnection();
    echo "[OK] Ligação ao banco de dados estabelecida.\n";
} catch (\Exception $e) {
    echo "[ERRO FATAL] Não foi possível ligar ao banco de dados:\n";
    echo "  " . $e->getMessage() . "\n";
    echo "\nVerifique as configurações no ficheiro .env\n";
    exit(1);
}

// --- Criar Administrador Padrão (se não existir nenhum) ---
$userModel = new \App\Models\User();

$stmt = $db->query("SELECT COUNT(*) FROM users WHERE role = 'admin'");
$adminCount = (int) $stmt->fetchColumn();

if ($adminCount > 0) {
    echo "[INFO] Já existe(m) {$adminCount} administrador(es) no sistema. Nenhuma ação necessária.\n";
} else {
    echo "[AVISO] Nenhum administrador encontrado. A criar utilizador padrão...\n";

    $result = $userModel->createAdminIfNotExists();

    if (is_string($result)) {
        echo "[OK] Administrador criado com sucesso!\n";
        echo "  E-mail: admin@sgpt.com\n";
        echo "  Senha inicial gerada: $result\n";
        echo "\n[IMPORTANTE] Aceda ao sistema, inicie sessão com estas credenciais e altere a senha imediatamente!\n";
    } else {
        echo "[ERRO] Falha ao criar o utilizador administrador.\n";
        echo "  Verifique se a estrutura do banco de dados está correta (database.sql foi importado?).\n";
    }
}

echo "\n=================================================\n";
echo " Inicialização concluída.\n";
echo "=================================================\n";
echo "\n[SEGURANÇA] Após confirmar o login, APAGUE ou RENOMEIE este ficheiro (setup.php).\n";
