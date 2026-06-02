<?php

/**
 * ============================================================
 * SGPT - Database.php
 * ============================================================
 * Classe responsável pela conexão à base de dados MySQL.
 *
 * Implementa o padrão Singleton: garante que exista apenas
 * UMA instância de ligação PDO durante todo o ciclo de vida
 * de um pedido HTTP. Isso evita a criação de múltiplas
 * conexões desnecessárias à base de dados.
 *
 * Utilização:
 *   $pdo = Database::getInstance()->getConnection();
 *
 * As credenciais são lidas do ficheiro .env na raiz do projeto.
 * ============================================================
 */

namespace App\Core;

use PDO;
use PDOException;

class Database
{
    /** @var Database|null Instância única da classe (padrão Singleton) */
    private static $instance = null;

    /** @var PDO Objeto de conexão PDO com o MySQL */
    private $connection;

    // Credenciais de conexão - carregadas do ficheiro .env
    private $host;
    private $db_name;
    private $username;
    private $password;

    /**
     * Carrega variáveis de ambiente do ficheiro .env.
     * Suporta comentários com # e pares CHAVE=VALOR.
     * As variáveis ficam disponíveis via $_ENV.
     */
    private function loadEnv()
    {
        $envPath = __DIR__ . '/../../.env';
        if (file_exists($envPath)) {
            $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lines as $line) {
                // Ignorar linhas de comentário
                if (strpos(trim($line), '#') === 0) continue;
                if (strpos($line, '=') !== false) {
                    list($name, $value) = explode('=', $line, 2);
                    $_ENV[trim($name)] = trim($value);
                }
            }
        }
    }

    /**
     * Construtor privado - inicializa a conexão PDO.
     * Privado para impedir instanciação direta (padrão Singleton).
     *
     * Configurações PDO utilizadas:
     *   - ERRMODE_EXCEPTION: lança exceções em erros SQL
     *   - FETCH_ASSOC: retorna arrays associativos por omissão
     *   - EMULATE_PREPARES false: usa prepared statements nativos
     */
    private function __construct()
    {
        $this->loadEnv();

        $this->host     = $_ENV['DB_HOST'] ?? 'localhost';
        $this->db_name  = $_ENV['DB_NAME'] ?? 'sgpt1';
        $this->username = $_ENV['DB_USER'] ?? 'root';
        $this->password = $_ENV['DB_PASS'] ?? '';

        try {
            $this->connection = new PDO(
                "mysql:host={$this->host};dbname={$this->db_name};charset=utf8mb4",
                $this->username,
                $this->password,
                [
                    // Lança PDOException em vez de retornar false/warnings
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    // Retorna sempre arrays associativos (chave => valor)
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    // Usa prepared statements reais no lado do servidor MySQL
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
        } catch (PDOException $e) {
            // Registar o erro no log sem expor detalhes ao utilizador
            error_log("DB Connection Error: " . $e->getMessage());
            http_response_code(500);
            die(json_encode(['error' => 'Erro interno do servidor']));
        }
    }

    /**
     * Retorna a instância única da classe Database.
     * Cria a instância na primeira chamada; reutiliza nas seguintes.
     *
     * @return Database
     */
    public static function getInstance()
    {
        if (!self::$instance) {
            self::$instance = new Database();
        }
        return self::$instance;
    }

    /**
     * Retorna o objeto PDO de conexão ativa.
     *
     * @return PDO
     */
    public function getConnection()
    {
        return $this->connection;
    }
}
