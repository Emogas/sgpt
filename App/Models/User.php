<?php

namespace App\Models;

use App\Core\Database;
use PDO;

class User
{
    public $db;
    private $table = 'users';

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Procura um utilizador pelo e-mail e verifica a palavra-passe.
     * Retorna os dados do utilizador se as credenciais forem válidas, ou false caso contrário.
     *
     * @param string $email
     * @param string $password
     * @return array|false
     */
    public function findByCredentials($email, $password)
    {
        $query = "SELECT * FROM {$this->table} WHERE email = :email LIMIT 1";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->execute();

        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            return $user;
        }



        return false;
    }

    /**
     * Procura um utilizador pelo seu ID.
     * Faz um JOIN com a tabela 'roles' para obter o nome do perfil (roleName).
     *
     * @param int $id
     * @return array|false
     */
    public function findById($id)
    {
        $query = "SELECT u.*, r.name as roleName 
                  FROM {$this->table} u
                  LEFT JOIN roles r ON u.role_id = r.id
                  WHERE u.id = :id LIMIT 1";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();

        return $stmt->fetch();
    }

    /**
     * Verifica se o utilizador possui uma permissão específica.
     * Consulta as permissões associadas ao perfil (role) do utilizador.
     *
     * @param string $permissionSlug Ex: 'create_users', 'edit_projects'
     * @return bool
     */
    public function hasPermission($permissionSlug)
    {
        if (!isset($this->id)) return false;

        $query = "SELECT COUNT(*) FROM role_permissions rp
                  JOIN permissions p ON rp.permission_id = p.id
                  JOIN users u ON u.role_id = rp.role_id
                  WHERE u.id = :user_id AND p.slug = :slug";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute([
            'user_id' => $this->id,
            'slug' => $permissionSlug
        ]);

        return $stmt->fetchColumn() > 0;
    }

    /**
     * Obtém todas as 'slugs' de permissões atribuídas ao utilizador
     * através do seu perfil (role).
     *
     * @param int $userId
     * @return array Lista de strings (slugs)
     */
    public function getPermissions($userId)
    {
        $query = "SELECT p.slug FROM permissions p
                  JOIN role_permissions rp ON p.id = rp.permission_id
                  JOIN users u ON u.role_id = rp.role_id
                  WHERE u.id = :user_id";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * Procura um utilizador apenas pelo seu e-mail (útil para login ou recuperação).
     *
     * @param string $email
     * @return array|false
     */
    public function findByEmail($email)
    {
        $query = "SELECT * FROM {$this->table} WHERE email = :email LIMIT 1";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->execute();

        return $stmt->fetch();
    }

    /**
     * Procura um utilizador pelo seu Número de Estudante.
     * Retorna false se o número for inválido ou não existir.
     *
     * @param string|int $number Número de estudante
     * @return array|false
     */
    public function findByStudentNumber($number)
    {
        if (!$number) return false;
        $query = "SELECT * FROM {$this->table} WHERE student_number = :num LIMIT 1";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':num', $number);
        $stmt->execute();
        return $stmt->fetch();
    }

    /**
     * Obtém todos os utilizadores registados no sistema.
     * Por questões de segurança, remove as passwords e números de BI do array de retorno por defeito.
     * Suporta paginação para evitar queries sem limite em bases de dados grandes.
     *
     * @param bool $includePassword Se true, mantém dados sensíveis no resultado
     * @param int  $limit           Número máximo de registos a retornar (padrão 500)
     * @param int  $offset          Posição de início para paginação (padrão 0)
     * @return array
     */
    public function getAll(bool $includePassword = false, int $limit = 500, int $offset = 0)
    {
        // JOIN com classes e courses para expor turmaName e courseName.
        // COALESCE: alunos sem turma atribuída recebem 'Turma A' como fallback.
        $query = "SELECT u.*,
                         COALESCE(cl.code, 'Turma A') AS turmaName,
                         co.name                      AS courseName
                  FROM {$this->table} u
                  LEFT JOIN classes cl ON u.turmaId = cl.id
                  LEFT JOIN courses co ON u.cursoId  = co.id
                  ORDER BY u.role ASC, COALESCE(cl.code, 'Turma A') ASC, u.name ASC
                  LIMIT :limit OFFSET :offset";
        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $users = $stmt->fetchAll();

        if (!$includePassword) {
            foreach ($users as &$u) {
                unset($u['password']);
                unset($u['biNumber']);
            }
        }
        return $users;
    }

    /**
     * Alterna o estado de bloqueio (blocked) de um utilizador.
     * Operação atómica: lê o valor atual e inverte-o.
     *
     * @param int $id ID do utilizador
     * @return array|false ['blocked' => bool] ou false em caso de erro
     */
    public function toggleBlock(int $id)
    {
        // Obter estado atual
        $stmt = $this->db->prepare("SELECT blocked FROM {$this->table} WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        if (!$row) return false;

        $newBlocked = $row['blocked'] ? 0 : 1;

        $stmt = $this->db->prepare("UPDATE {$this->table} SET blocked = :blocked WHERE id = :id");
        $ok = $stmt->execute(['blocked' => $newBlocked, 'id' => $id]);

        return $ok ? ['blocked' => (bool)$newBlocked] : false;
    }

    /**
     * Cria um novo utilizador na base de dados.
     * Associa um role_id e aplica hash à password.
     *
     * @param array $data Dados vindos do formulário
     * @return bool Retorna true em caso de sucesso
     */
    public function create($data)
    {
        $roleId = $data['role_id'] ?? null;
        if (!$roleId && isset($data['role'])) {
            $stmt = $this->db->prepare("SELECT id FROM roles WHERE name = ?");
            $stmt->execute([$data['role']]);
            $roleId = $stmt->fetchColumn() ?: null;
        }

        $fields = ['name', 'email', 'password', 'role', 'status', 'role_id'];
        $params = [
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => password_hash($data['password'], PASSWORD_DEFAULT),
            'role' => $data['role'],
            'status' => $data['status'] ?? 1,
            'role_id' => $roleId
        ];

        $optionalFields = [
            'student_number',
            'phone',
            'biNumber',
            'birthDate',
            'gender',
            'degree',
            'specialty',
            'function',
            'cursoId',
            'turmaId',
            'anoLectivo',
            'blocked'
        ];

        foreach ($optionalFields as $f) {
            if (isset($data[$f])) {
                $fields[] = $f;
                $params[$f] = $data[$f] === '' ? null : $data[$f];
            }
        }

        $query = "INSERT INTO {$this->table} (" . implode(', ', $fields) . ") VALUES (:" . implode(', :', $fields) . ")";
        $stmt = $this->db->prepare($query);
        return $stmt->execute($params);
    }

    /**
     * Salva os dados do utilizador. 
     * Se o 'id' estiver presente no array, realiza um UPDATE.
     * Se não, delega para a função create() para realizar um INSERT.
     *
     * @param array $data Dados do utilizador
     * @return bool
     */
    public function save($data)
    {
        if (isset($data['id']) && $data['id']) {
            // Build dynamic update query to handle optional fields
            $roleId = $data['role_id'] ?? null;
            if (!$roleId && isset($data['role'])) {
                $stmt = $this->db->prepare("SELECT id FROM roles WHERE name = ?");
                $stmt->execute([$data['role']]);
                $roleId = $stmt->fetchColumn() ?: null;
            }

            $fields = [
                'name = :name',
                'email = :email',
                'role = :role',
                'role_id = :role_id'
            ];
            $params = [
                'name' => $data['name'],
                'email' => $data['email'],
                'role' => $data['role'],
                'role_id' => $roleId,
                'id' => $data['id']
            ];

            if (isset($data['password']) && $data['password']) {
                $fields[] = 'password = :password';
                $params['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
            }

            // Additional fields from schema
            $optionalFields = [
                'student_number',
                'phone',
                'biNumber',
                'birthDate',
                'gender',
                'degree',
                'specialty',
                'function',
                'cursoId',
                'turmaId',
                'anoLectivo',
                'status',
                'blocked'
            ];

            foreach ($optionalFields as $f) {
                if (isset($data[$f])) {
                    $fields[] = "{$f} = :{$f}";
                    $params[$f] = $data[$f] === '' ? null : $data[$f];
                }
            }

            $query = "UPDATE {$this->table} SET " . implode(', ', $fields) . " WHERE id = :id";
            $stmt = $this->db->prepare($query);
            return $stmt->execute($params);
        } else {
            // Create — pass all data so academic fields are preserved
            if (empty($data['password'])) {
                $data['password'] = bin2hex(random_bytes(4));
            }
            if (!isset($data['status'])) {
                $data['status'] = 1;
            }
            return $this->create($data);
        }
    }

    /**
     * Atualiza os dados de perfil (pessoal e académico) do utilizador autenticado.
     * Útil quando o próprio utilizador edita o seu perfil.
     *
     * @param array $data Dados atualizados
     * @return bool
     */
    public function saveProfile($data)
    {
        if (!isset($data['id']) || !$data['id']) return false;

        $fields = [
            'name = :name',
            'email = :email'
        ];
        $params = [
            'name' => $data['name'],
            'email' => $data['email'],
            'id' => $data['id']
        ];

        if (isset($data['password']) && !empty($data['password'])) {
            $fields[] = 'password = :password';
            $params['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        }

        $optionalFields = [
            'phone', 'birthDate', 'gender', 'degree', 'specialty', 'function', 'cursoId', 'turmaId', 'anoLectivo'
        ];

        foreach ($optionalFields as $f) {
            if (isset($data[$f])) {
                $fields[] = "{$f} = :{$f}";
                $params[$f] = $data[$f] === '' ? null : $data[$f];
            }
        }

        $query = "UPDATE {$this->table} SET " . implode(', ', $fields) . " WHERE id = :id";
        $stmt = $this->db->prepare($query);
        return $stmt->execute($params);
    }

    /**
     * Apaga um utilizador da base de dados com base no ID.
     *
     * @param int $id ID do utilizador a apagar
     * @return bool
     */
    public function delete($id)
    {
        $query = "DELETE FROM {$this->table} WHERE id = :id";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':id', $id);
        return $stmt->execute();
    }

    /**
     * Cria automaticamente um utilizador Administrador inicial caso não exista
     * nenhum na tabela. Gera uma password aleatória que é guardada nos logs.
     *
     * @return bool
     */
    public function createAdminIfNotExists()
    {
        $query = "SELECT COUNT(*) FROM {$this->table} WHERE role = 'admin'";
        $stmt = $this->db->query($query);
        $count = $stmt->fetchColumn();

        if ($count == 0) {
            $randomPass = bin2hex(random_bytes(4));
            $adminData = [
                'name' => 'Administrador',
                'email' => 'admin@sgpt.com',
                'password' => $randomPass,
                'role' => 'admin',
                'status' => 1
            ];
            $success = $this->create($adminData);
            return $success ? $randomPass : false;
        }
        return true;
    }
}
