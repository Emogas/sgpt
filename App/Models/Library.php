<?php

/**
 * ============================================================
 * SGPT - Library.php  (Model)
 * ============================================================
 * Model responsável por toda a interação com a tabela 'library'
 * na base de dados.
 *
 * Estrutura da tabela 'library':
 *   id          INT AUTO_INCREMENT PRIMARY KEY
 *   title       VARCHAR(255) NOT NULL
 *   description TEXT
 *   file_path   VARCHAR(500) - Caminho relativo à raiz do projeto
 *   category    VARCHAR(50)  - Um dos valores de VALID_CATEGORIES
 *   projectId   INT NULL     - FK para projects (para visibilidade restrita)
 *   uploadedBy  INT          - FK para users (quem submeteu)
 *   status      ENUM('Pendente','Aprovado','Rejeitado','Arquivado') DEFAULT 'Pendente'
 *   visibility  ENUM('public','group','advisor') DEFAULT 'public'
 *   created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
 *
 * CONSTANTES:
 *   STORAGE_PATH    → Subdiretório relativo onde os ficheiros são guardados
 *   VALID_CATEGORIES → Categorias aceites para validação no Controller
 *
 * MÉTODO PRINCIPAL: search()
 *   Construção dinâmica de SQL com condições de acesso RBAC.
 *   Estudantes e professores veem apenas documentos a que têm acesso.
 *   Admins veem todos os documentos sem restrição.
 * ============================================================
 */

namespace App\Models;

use App\Core\Database;
use PDO;

class Library
{
    /** @var PDO Conexão à base de dados */
    private $db;

    /** @var string Nome da tabela na BD */
    private $table = 'library';

    /** Diretório de armazenamento dos ficheiros da biblioteca (relativo à raiz) */
    const STORAGE_PATH = 'storage/library/';

    /** Categorias válidas para documentos na biblioteca */
    const VALID_CATEGORIES = [
        'Projeto', 'TCC', 'Trabalho', 'Manual', 'Norma',
        'Relatório', 'Artigo', 'Tutorial', 'Template', 'Outro'
    ];

    /**
     * Inicializa a conexão à BD e garante que o diretório
     * de armazenamento existe (cria-o se necessário).
     */
    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
        // Garantir existência do diretório de armazenamento
        $absPath = dirname(__DIR__, 2) . '/' . self::STORAGE_PATH;
        if (!is_dir($absPath)) {
            mkdir($absPath, 0755, true);
        }
    }

    /**
     * Pesquisa documentos na biblioteca com filtros e controlo de acesso.
     *
     * Constrói dinamicamente uma query SQL com cláusulas WHERE encadeadas,
     * aplicando filtros opcionais e condições de acesso RBAC.
     *
     * Filtros suportados ($filters):
     *   'category'    → Filtrar por tipo de documento
     *   'course_area' → Filtrar por área curricular
     *   'q'           → Pesquisa textual em título, descrição, autor e tags
     *   'status'      → Filtrar por estado de moderação (ex: admin ver Pendentes)
     *   'userId'      → ID do utilizador para aplicar controlo de acesso
     *   'role'        → Role do utilizador para determinar nível de acesso
     *
     * Lógica de acesso para estudantes e professores ($accessCondition):
     *   - Documentos 'Aprovado' com visibilidade 'public': todos podem ver
     *   - Documentos do próprio utilizador: sempre visíveis (mesmo Pendente)
     *   - Documentos 'group'/'advisor': visíveis apenas se o utilizador
     *     pertencer ao projeto associado (via studentId, advisorId ou group_members)
     *
     * Para admins: nenhuma condição de acesso é adicionada → veem tudo.
     *
     * A query faz JOIN com 'users' (para o nome do autor) e
     * 'projects' (para o título do projeto associado e dados de acesso).
     *
     * @param array $filters Critérios de pesquisa e controlo de acesso
     * @return array Lista de documentos encontrados
     */
    public function search(array $filters = []): array
    {
        // Começar com condição sempre verdadeira para facilitar o encadeamento
        $where  = ['1=1'];
        $params = [];

        // Filtro por categoria (ex: 'Projeto', 'TCC')
        if (!empty($filters['category'])) {
            $where[]             = 'l.category = :category';
            $params['category'] = $filters['category'];
        }

        // Filtro por área de curso
        if (!empty($filters['course_area'])) {
            $where[]               = 'l.course_area = :course_area';
            $params['course_area'] = $filters['course_area'];
        }

        // Pesquisa textual com LIKE em múltiplas colunas
        if (!empty($filters['q'])) {
            $where[]     = '(l.title LIKE :q OR l.description LIKE :q OR l.author LIKE :q OR l.tags LIKE :q)';
            $params['q'] = '%' . $filters['q'] . '%';
        }

        // Filtro por estado de moderação (ex: admin ver apenas 'Pendente')
        if (!empty($filters['status'])) {
            $where[]          = 'l.status = :status';
            $params['status'] = $filters['status'];
        }

        // Condição de acesso RBAC para estudantes e professores
        // (admins não passam por este bloco — veem tudo)
        if (!empty($filters['userId']) && !empty($filters['role'])) {
            $userId = $filters['userId'];
            $role   = $filters['role'];

            if ($role === 'estudante' || $role === 'professor') {
                // Condição SQL que implementa as regras RBAC:
                //   OR1: Documento público e aprovado → acessível a todos
                //   OR2: É o próprio autor → acesso sempre, mesmo se Pendente
                //   OR3: Visibilidade 'group' + pertence ao projeto (como aluno, orientador ou membro do grupo)
                //   OR4: Visibilidade 'advisor' + mesma lógica de pertença ao projeto
                $accessCondition = "(
                    (l.status = 'Aprovado' AND l.visibility = 'public') OR
                    l.uploadedBy = :userId OR
                    (l.visibility = 'group' AND p.id IS NOT NULL AND
                        (p.studentId = :userId OR p.advisorId = :userId OR
                         p.groupId IN (SELECT groupId FROM group_members WHERE studentId = :userId))) OR
                    (l.visibility = 'advisor' AND p.id IS NOT NULL AND
                        (p.studentId = :userId OR p.advisorId = :userId OR
                         p.groupId IN (SELECT groupId FROM group_members WHERE studentId = :userId)))
                )";
                $where[]          = $accessCondition;
                $params['userId'] = $userId;
            }
            // Para 'admin': não adicionar condição → vê todos os documentos
        }

        // Construir a query final com todos os filtros e JOINs
        $sql = "SELECT l.*, u.name as uploaderName, p.title as projectTitle
                FROM {$this->table} l
                LEFT JOIN users u ON l.uploadedBy = u.id       -- Nome do autor
                LEFT JOIN projects p ON l.projectId = p.id     -- Dados do projeto associado
                WHERE " . implode(' AND ', $where) . "
                ORDER BY l.created_at DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Insere um novo documento na tabela library.
     *
     * Todos os campos têm valores por omissão seguros:
     *   status     → 'Pendente' (requer aprovação)
     *   visibility → 'public'
     *   projectId  → null (sem projeto associado)
     *
     * @param array $data Dados do documento a inserir
     * @return bool true se a inserção foi bem-sucedida
     */
    public function add($data)
    {
        $query = "INSERT INTO {$this->table}
                    (title, description, file_path, category, projectId, uploadedBy, status, visibility)
                  VALUES
                    (:title, :description, :file_path, :category, :projectId, :uploadedBy, :status, :visibility)";
        $stmt = $this->db->prepare($query);
        return $stmt->execute([
            'title'       => $data['title'],
            'description' => $data['description'] ?? null,
            'file_path'   => $data['file_path'],
            'category'    => $data['category'],
            'projectId'   => $data['projectId']  ?? null,
            'uploadedBy'  => $data['uploadedBy'],
            'status'      => $data['status']     ?? 'Pendente',
            'visibility'  => $data['visibility'] ?? 'public'
        ]);
    }

    /**
     * Elimina um documento da biblioteca e o seu ficheiro físico.
     *
     * IMPORTANTE: O ficheiro físico só é eliminado do disco se
     * pertencer ao diretório storage/library/ (STORAGE_PATH).
     *
     * Razão: Alguns documentos podem ter o file_path apontando para
     * storage/documents/ (entregas académicas promovidas à biblioteca
     * após avaliação). Esses ficheiros NÃO devem ser removidos do disco
     * ao eliminar o registo da biblioteca, pois são entregas originais.
     *
     * @param int $id ID do documento a eliminar
     * @return bool true se a eliminação foi bem-sucedida
     */
    public function delete($id)
    {
        // Obter o caminho do ficheiro antes de apagar o registo da BD
        $stmt = $this->db->prepare("SELECT file_path FROM {$this->table} WHERE id = ?");
        $stmt->execute([$id]);
        $doc = $stmt->fetch();

        if ($doc) {
            $filePath = $doc['file_path'];
            $absPath  = dirname(__DIR__, 2) . '/' . $filePath;

            // Verificar se o ficheiro pertence ao diretório da biblioteca
            // (e não a storage/documents/ ou outro diretório)
            $isLibraryFile = (strpos($filePath, self::STORAGE_PATH) === 0);

            // Apagar ficheiro físico apenas se for um ficheiro da biblioteca
            if ($isLibraryFile && file_exists($absPath)) {
                unlink($absPath);
            }
        }

        // Apagar o registo da base de dados
        $query = "DELETE FROM {$this->table} WHERE id = :id";
        $stmt  = $this->db->prepare($query);
        return $stmt->execute(['id' => $id]);
    }

    /**
     * Verifica se um projeto já tem documentos na biblioteca.
     * Usado para evitar duplicação ao promover entregas para a biblioteca.
     *
     * @param int $projectId ID do projeto a verificar
     * @return bool true se já existir pelo menos um documento do projeto
     */
    public function isProjectInLibrary($projectId)
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM {$this->table} WHERE projectId = ?");
        $stmt->execute([$projectId]);
        return $stmt->fetchColumn() > 0;
    }
}
