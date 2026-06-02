<?php

/**
 * ============================================================
 * SGPT - LibraryController.php
 * ============================================================
 * Gere todas as operações da Biblioteca Virtual.
 *
 * A Biblioteca Virtual é um repositório de documentos académicos
 * com controlo de acesso baseado em papéis (RBAC) e um fluxo
 * de moderação administrativa antes da publicação pública.
 *
 * ENDPOINTS:
 *   GET  api/library            → list()    → Listar documentos (filtrado)
 *   POST api/library/upload     → upload()  → Publicar novo documento
 *   POST api/library/delete     → delete()  → Eliminar documento
 *   GET  api/library/download   → download()→ Descarregar ficheiro
 *   GET  api/library/view       → view()    → Visualizar inline
 *   POST api/library/approve    → approve() → Aprovar/rejeitar (admin)
 *
 * ESTADOS DE MODERAÇÃO (coluna 'status'):
 *   'Pendente'  → Recém submetido por estudante; aguarda aprovação admin
 *   'Aprovado'  → Aprovado pelo admin; visível conforme visibilidade
 *   'Rejeitado' → Rejeitado pelo admin; mantido para histórico
 *   'Arquivado' → Removido da circulação mas preservado no sistema
 *
 * NÍVEIS DE VISIBILIDADE (coluna 'visibility'):
 *   'public'  → Todos os utilizadores autenticados (após aprovação)
 *   'group'   → Apenas membros do grupo do projeto associado
 *   'advisor' → Membros do grupo + orientador do projeto
 *
 * REGRAS DE ELIMINAÇÃO:
 *   admin     → Pode eliminar qualquer documento
 *   professor → Pode eliminar apenas os seus próprios documentos
 *   estudante → Pode eliminar apenas os seus documentos 'Pendente'
 * ============================================================
 */

namespace App\Controllers;

use App\Models\Library;
use App\Models\Project;
use App\Middleware\AuthMiddleware;
use App\Core\Database;

class LibraryController
{
    /**
     * Construtor executado em todos os endpoints da Biblioteca.
     *
     * Define sempre Content-Type: application/json porque todos
     * os endpoints desta classe respondem com JSON.
     *
     * Verifica autenticação via AuthMiddleware::check().
     *
     * Para pedidos de mutação (não-GET), verifica também o token
     * CSRF para prevenir ataques Cross-Site Request Forgery.
     */
    public function __construct()
    {
        header('Content-Type: application/json');
        AuthMiddleware::check();
        // Verificar CSRF apenas em pedidos que modificam dados (POST, PUT, DELETE)
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            \App\Core\CSRF::verify();
        }
    }

    /**
     * Verifica se um utilizador tem permissão para aceder a um documento.
     *
     * Lógica de acesso (aplicada por ordem de prioridade):
     *   1. Admin → acesso total, sempre permitido
     *   2. Dono do documento (uploadedBy) → acesso total ao seu próprio
     *   3. Documento não 'Aprovado' → negado para todos os outros
     *   4. Visibilidade 'public' → permitido a qualquer autenticado
     *   5. Visibilidade 'group'/'advisor' → verificar se o utilizador
     *      pertence ao projeto associado (studentId, advisorId, groupId)
     *
     * Esta verificação é feita no servidor, em cada pedido de download
     * ou visualização, garantindo que nenhum utilizador acede a um
     * documento a que não tem direito mesmo conhecendo o seu ID.
     *
     * @param array $doc  Registo do documento da BD (com status, visibility, projectId...)
     * @param array $user Dados do utilizador da sessão (id, role)
     * @return bool true se o acesso for permitido
     */
    private function checkAccess($doc, $user)
    {
        // Regra 1: Admin tem acesso a tudo
        if ($user['role'] === 'admin') return true;

        // Regra 2: O próprio autor tem sempre acesso ao seu documento
        if ($doc['uploadedBy'] == $user['id']) return true;

        // Regra 3: Documentos não aprovados não são acessíveis a terceiros
        if ($doc['status'] !== 'Aprovado') return false;

        // Regra 4: Documentos públicos são acessíveis a todos
        if ($doc['visibility'] === 'public') return true;

        // Regra 5: Verificar associação ao projeto para visibilidade restrita
        if ($doc['projectId']) {
            $db   = Database::getInstance()->getConnection();
            // Obter dados do projeto associado (aluno, orientador, grupo)
            $stmt = $db->prepare("
                SELECT p.studentId, p.advisorId, p.groupId
                FROM projects p
                WHERE p.id = ?
            ");
            $stmt->execute([$doc['projectId']]);
            $p = $stmt->fetch();

            if ($p) {
                // Aluno dono do projeto ou orientador têm acesso
                if ($p['studentId'] == $user['id'] || $p['advisorId'] == $user['id']) return true;
                // Verificar se o utilizador é membro do grupo do projeto
                if ($p['groupId']) {
                    $stmt2 = $db->prepare("SELECT 1 FROM group_members WHERE groupId = ? AND studentId = ?");
                    $stmt2->execute([$p['groupId'], $user['id']]);
                    if ($stmt2->fetch()) return true;
                }
            }
        }

        // Se nenhuma regra permitiu o acesso, negar
        return false;
    }

    /**
     * Lista os documentos da biblioteca acessíveis ao utilizador atual.
     *
     * Filtros suportados via GET:
     *   ?category=Projeto   → filtrar por categoria
     *   ?area=Informática   → filtrar por área de curso
     *   ?q=pesquisa         → pesquisa textual (título, descrição, autor)
     *   ?status=Pendente    → filtrar por estado (admin vê pendentes)
     *
     * Para estudantes e professores, o Model aplica automaticamente
     * uma cláusula SQL de controlo de acesso baseada no userId,
     * garantindo que apenas veem documentos que lhes são permitidos.
     *
     * Admins veem todos os documentos sem restrição de acesso.
     */
    public function list()
    {
        $currentUser = $_SESSION['user'];

        $library = new Library();
        $filters = [
            'category'    => $_GET['category'] ?? null, // Filtrar por tipo de documento
            'course_area' => $_GET['area']     ?? null, // Filtrar por área curricular
            'q'           => $_GET['q']        ?? null, // Pesquisa textual livre
            'status'      => $_GET['status']   ?? null, // Filtrar por estado de moderação
            'userId'      => $currentUser['id'],        // Passado ao Model para filtro de acesso
            'role'        => $currentUser['role'],      // Passado ao Model para lógica RBAC
        ];
        $items = $library->search($filters);

        echo json_encode($items);
    }

    /**
     * Faz o upload de um novo documento para a Biblioteca Virtual.
     *
     * Fluxo de upload:
     *   1. Validar role (admin, professor, estudante)
     *   2. Verificar presença de campos obrigatórios
     *   3. Verificar MIME type real do ficheiro (não confiar na extensão)
     *   4. Mapear MIME → extensão segura (anti-bypass de extensão)
     *   5. Verificar categorias permitidas por role (estudantes: Projeto/TCC/Trabalho)
     *   6. Mover o ficheiro para storage/library/ com nome único
     *   7. Inserir registo na BD com status adequado ao role
     *
     * Status inicial:
     *   estudante → 'Pendente' (requer aprovação do admin)
     *   professor/admin → 'Aprovado' (publicação imediata)
     *
     * Segurança:
     *   - MIME type verificado com finfo (não pela extensão do nome)
     *   - Extensão forçada pelo mapeamento interno (evita file.php.zip)
     *   - Nome do ficheiro gerado com uniqid() para evitar conflitos
     */
    public function upload()
    {
        // Verificar que o role tem permissão para publicar
        AuthMiddleware::requireRole('admin', 'professor', 'estudante');

        // Validar presença de dados obrigatórios
        if (!isset($_FILES['file']) || !isset($_POST['title']) || !isset($_POST['category'])) {
            error_log("Library upload failed: Missing required data (file, title, or category).");
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Dados incompletos. Verifique se selecionou o ficheiro e preencheu todos os campos.']);
            return;
        }

        $file        = $_FILES['file'];
        $title       = $_POST['title'];
        $description = $_POST['description'] ?? '';
        $category    = $_POST['category'];
        $projectId   = !empty($_POST['projectId']) ? $_POST['projectId'] : null;
        $visibility  = $_POST['visibility'] ?? 'public'; // Visibilidade escolhida pelo utilizador
        $userId      = $_SESSION['user']['id'];
        $role        = $_SESSION['user']['role'];

        // Estudantes ficam em moderação; professores/admins publicam imediatamente
        $status = ($role === 'estudante') ? 'Pendente' : 'Aprovado';

        // Validar categoria contra lista permitida no Model
        if (!in_array($category, Library::VALID_CATEGORIES)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Categoria inválida.']);
            return;
        }

        // Verificar o MIME type real do ficheiro (independente do nome/extensão)
        // finfo lê os "magic bytes" do início do ficheiro — muito mais fiável que pathinfo()
        $finfo    = new \finfo(FILEINFO_MIME_TYPE);
        $realMime = $finfo->file($file['tmp_name']);

        // Lista de MIMEs aceites pela biblioteca
        $allowedMimes = [
            'application/pdf',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document', // .docx
            'application/zip',
            'application/x-zip-compressed',
            'application/msword',                                                        // .doc
            'application/vnd.ms-powerpoint',                                            // .ppt
            'application/vnd.openxmlformats-officedocument.presentationml.presentation',// .pptx
            'image/jpeg',
            'image/png',
            'text/plain'
        ];

        if (!in_array($realMime, $allowedMimes)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Tipo de ficheiro não permitido por questões de segurança.']);
            return;
        }

        // Mapeamento MIME → extensão segura
        // Isto evita que um ficheiro .php renomeado para .zip passe a validação
        $extMap = [
            'application/pdf'           => 'pdf',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
            'application/zip'           => 'zip',
            'application/x-zip-compressed' => 'zip',
            'application/msword'        => 'doc',
            'application/vnd.ms-powerpoint' => 'ppt',
            'application/vnd.openxmlformats-officedocument.presentationml.presentation' => 'pptx',
            'image/jpeg'                => 'jpg',
            'image/png'                 => 'png',
            'text/plain'                => 'txt'
        ];
        $safeExt = $extMap[$realMime] ?? 'bin';

        // Estudantes apenas podem publicar trabalhos académicos
        if ($role === 'estudante') {
            if ($category !== 'Projeto' && $category !== 'TCC' && $category !== 'Trabalho') {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Como estudante, só pode publicar na categoria Projeto, TCC ou Trabalho.']);
                return;
            }
        }

        // Garantir que o diretório de destino existe
        $storageDir = dirname(__DIR__, 2) . '/' . Library::STORAGE_PATH;
        if (!is_dir($storageDir)) {
            mkdir($storageDir, 0755, true);
        }

        // Gerar nome único para o ficheiro (evita colisões e expõe o nome original)
        $fileName = uniqid('lib_', true) . '_' . basename($file['name']);
        // Forçar extensão segura derivada do MIME type real
        $fileName = pathinfo($fileName, PATHINFO_FILENAME) . '.' . $safeExt;
        $destPath = $storageDir . $fileName;

        // Mover ficheiro do diretório temporário para o destino final
        if (move_uploaded_file($file['tmp_name'], $destPath)) {
            $library = new Library();
            $success = $library->add([
                'title'       => $title,
                'description' => $description,
                'file_path'   => Library::STORAGE_PATH . $fileName,
                'category'    => $category,
                'projectId'   => $projectId,
                'uploadedBy'  => $userId,
                'status'      => $status,      // 'Pendente' ou 'Aprovado'
                'visibility'  => $visibility   // 'public', 'group' ou 'advisor'
            ]);

            if (!$success) {
                error_log("Library upload failed: Database insert error for title $title");
            }

            echo json_encode(['success' => $success]);
        } else {
            error_log("Library upload failed: Could not move file to $destPath. Upload error code: " . $file['error']);
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Falha ao mover arquivo. Verifique permissões da pasta storage/library/']);
        }
    }

    /**
     * Elimina um documento da biblioteca com verificação de permissões.
     *
     * Regras de eliminação:
     *   admin     → pode eliminar qualquer documento
     *   professor → pode eliminar apenas documentos seus
     *   estudante → pode eliminar apenas os seus documentos 'Pendente'
     *               (não pode apagar um trabalho já aprovado/publicado)
     *
     * O Model Library::delete() remove também o ficheiro físico do disco,
     * mas apenas se pertencer ao diretório storage/library/ (não a storage/documents/).
     *
     * @body JSON {id: int} → ID do documento a eliminar
     */
    public function delete()
    {
        AuthMiddleware::requireRole('admin', 'professor', 'estudante');
        $data = json_decode(file_get_contents('php://input'), true);

        if (!isset($data['id'])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'ID necessário']);
            return;
        }

        $id = $data['id'];
        $db = Database::getInstance()->getConnection();
        // Obter dados do documento para verificar propriedade e estado
        $stmt = $db->prepare("SELECT uploadedBy, status FROM library WHERE id = ?");
        $stmt->execute([$id]);
        $doc = $stmt->fetch();

        if (!$doc) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Documento não encontrado']);
            return;
        }

        $currentUser = $_SESSION['user'];
        $role        = $currentUser['role'];
        $userId      = $currentUser['id'];

        // Verificar permissões (admin não passa por este bloco)
        if ($role !== 'admin') {
            // Qualquer não-admin só pode apagar os seus próprios documentos
            if ($doc['uploadedBy'] != $userId) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Não tem permissão para apagar este documento']);
                return;
            }
            // Estudantes só podem apagar documentos ainda não processados
            if ($role === 'estudante' && $doc['status'] !== 'Pendente') {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Estudantes só podem apagar documentos pendentes']);
                return;
            }
        }

        $library = new Library();
        echo json_encode(['success' => $library->delete($id)]);
    }

    /**
     * Serve o download de um ficheiro da biblioteca.
     *
     * Antes de enviar o ficheiro, verifica permissões via checkAccess().
     * O nome do ficheiro no download usa o título do documento, não o
     * nome interno (que contém uniqid), preservando a apresentação.
     *
     * Headers enviados:
     *   Content-Type: application/octet-stream → força download
     *   Content-Disposition: attachment → nome do ficheiro no download
     *
     * @query ?id=<int> ID do documento a descarregar
     */
    public function download()
    {
        $id = $_GET['id'] ?? null;
        if (!$id) { http_response_code(400); return; }

        $db   = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT file_path, title, category, uploadedBy, status, visibility, projectId FROM library WHERE id = ?");
        $stmt->execute([$id]);
        $doc = $stmt->fetch();

        if ($doc) {
            $currentUser = $_SESSION['user'];
            // Verificar acesso antes de servir o ficheiro
            if (!$this->checkAccess($doc, $currentUser)) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Sem permissão para baixar este documento.']);
                exit;
            }

            $ext     = strtolower(pathinfo($doc['file_path'], PATHINFO_EXTENSION));
            $absPath = dirname(__DIR__, 2) . '/' . $doc['file_path'];
            if (file_exists($absPath)) {
                // Forçar download com nome limpo (título + extensão segura)
                header('Content-Type: application/octet-stream');
                header('Content-Disposition: attachment; filename="' . $doc['title'] . '.' . $ext . '"');
                readfile($absPath);
                exit;
            }
        }
        http_response_code(404);
    }

    /**
     * Serve a visualização inline de um documento (sem forçar download).
     *
     * Idêntico a download() mas com Content-Disposition: inline,
     * o que permite ao browser mostrar PDFs e imagens diretamente.
     *
     * O Content-Type correto é definido pela extensão do ficheiro
     * para que o browser saiba como renderizar o conteúdo.
     *
     * @query ?id=<int> ID do documento a visualizar
     */
    public function view()
    {
        $id = $_GET['id'] ?? null;
        if (!$id) { http_response_code(400); return; }

        $db   = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT file_path, title, category, uploadedBy, status, visibility, projectId FROM library WHERE id = ?");
        $stmt->execute([$id]);
        $doc = $stmt->fetch();

        if ($doc) {
            $currentUser = $_SESSION['user'];
            if (!$this->checkAccess($doc, $currentUser)) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Sem permissão para visualizar este documento.']);
                exit;
            }

            $ext     = strtolower(pathinfo($doc['file_path'], PATHINFO_EXTENSION));
            $absPath = dirname(__DIR__, 2) . '/' . $doc['file_path'];
            if (file_exists($absPath)) {
                // Definir Content-Type correto para visualização inline
                $contentType = 'application/octet-stream'; // Fallback genérico
                if ($ext === 'pdf')              $contentType = 'application/pdf';
                elseif ($ext === 'png')          $contentType = 'image/png';
                elseif (in_array($ext, ['jpg', 'jpeg'])) $contentType = 'image/jpeg';
                elseif ($ext === 'txt')          $contentType = 'text/plain';

                header("Content-Type: $contentType");
                // 'inline' pede ao browser para exibir, não descarregar
                header('Content-Disposition: inline; filename="' . $doc['title'] . '.' . $ext . '"');
                readfile($absPath);
                exit;
            }
        }
        http_response_code(404);
    }

    /**
     * Atualiza o estado de moderação de um documento (apenas Admin).
     *
     * Permite ao administrador aprovar, rejeitar ou arquivar
     * documentos submetidos por estudantes ou professores.
     *
     * Estados válidos para transição:
     *   'Aprovado'  → Documento publicado conforme a visibilidade definida
     *   'Rejeitado' → Documento não publicado; mantido para histórico
     *   'Arquivado' → Removido da circulação ativa mas preservado no sistema
     *
     * @body JSON {id: int, status: string}
     */
    public function approve()
    {
        // Apenas administradores podem moderar documentos
        AuthMiddleware::requireRole('admin');
        $data = json_decode(file_get_contents('php://input'), true);

        if (!isset($data['id']) || !isset($data['status'])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Dados incompletos']);
            return;
        }

        // Validar que o status solicitado é um dos valores permitidos
        $validStatuses = ['Aprovado', 'Rejeitado', 'Arquivado'];
        if (!in_array($data['status'], $validStatuses)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Status inválido']);
            return;
        }

        $db   = Database::getInstance()->getConnection();
        $stmt = $db->prepare("UPDATE library SET status = ? WHERE id = ?");
        $success = $stmt->execute([$data['status'], $data['id']]);

        echo json_encode(['success' => $success]);
    }
}
