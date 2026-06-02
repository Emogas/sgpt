<?php
require_once __DIR__ . '/../App/Core/Database.php';

$db = \App\Core\Database::getInstance()->getConnection();

$sql = "
-- 1. Tabela de Tarefas
CREATE TABLE IF NOT EXISTS tasks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    projectId INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    status ENUM('todo', 'doing', 'done') DEFAULT 'todo',
    priority ENUM('low', 'medium', 'high') DEFAULT 'medium',
    assigneeId INT,
    parentTaskId INT DEFAULT NULL,
    deadline DATE,
    position INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (projectId) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (assigneeId) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (parentTaskId) REFERENCES tasks(id) ON DELETE CASCADE
);

-- 2. Checklists por Tarefa
CREATE TABLE IF NOT EXISTS task_checklists (
    id INT AUTO_INCREMENT PRIMARY KEY,
    taskId INT NOT NULL,
    label VARCHAR(255) NOT NULL,
    checked BOOLEAN DEFAULT FALSE,
    FOREIGN KEY (taskId) REFERENCES tasks(id) ON DELETE CASCADE
);

-- 3. Dependências entre Tarefas
CREATE TABLE IF NOT EXISTS task_dependencies (
    taskId INT NOT NULL,
    dependsOnId INT NOT NULL,
    PRIMARY KEY (taskId, dependsOnId),
    FOREIGN KEY (taskId) REFERENCES tasks(id) ON DELETE CASCADE,
    FOREIGN KEY (dependsOnId) REFERENCES tasks(id) ON DELETE CASCADE
);

-- 4. Documentos (Upload Real)
CREATE TABLE IF NOT EXISTS documents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    projectId INT NOT NULL,
    uploadedBy INT NOT NULL,
    filename VARCHAR(255) NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    mime_type VARCHAR(100),
    size INT,
    version INT DEFAULT 1,
    parent_id INT DEFAULT NULL,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (projectId) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (uploadedBy) REFERENCES users(id),
    FOREIGN KEY (parent_id) REFERENCES documents(id) ON DELETE SET NULL
);

-- 5. Comentários em Projectos/Tarefas
CREATE TABLE IF NOT EXISTS comments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    projectId INT,
    taskId INT,
    userId INT NOT NULL,
    body TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (projectId) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (taskId) REFERENCES tasks(id) ON DELETE CASCADE,
    FOREIGN KEY (userId) REFERENCES users(id)
);

-- 6. Fases do Projecto (normalizado)
CREATE TABLE IF NOT EXISTS project_phases (
    id INT AUTO_INCREMENT PRIMARY KEY,
    projectId INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    status ENUM('pending', 'in_progress', 'completed') DEFAULT 'pending',
    startDate DATE,
    endDate DATE,
    order_num INT DEFAULT 0,
    FOREIGN KEY (projectId) REFERENCES projects(id) ON DELETE CASCADE
);

-- 7. Avaliações com Rubricas
CREATE TABLE IF NOT EXISTS evaluations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    projectId INT NOT NULL,
    evaluatorId INT NOT NULL,
    score DECIMAL(5,2),
    feedback TEXT,
    evaluated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (projectId) REFERENCES projects(id),
    FOREIGN KEY (evaluatorId) REFERENCES users(id)
);

CREATE TABLE IF NOT EXISTS rubrics (
    id INT AUTO_INCREMENT PRIMARY KEY,
    evaluationId INT NOT NULL,
    criterion VARCHAR(255) NOT NULL,
    score DECIMAL(5,2),
    max_score DECIMAL(5,2),
    comment TEXT,
    FOREIGN KEY (evaluationId) REFERENCES evaluations(id) ON DELETE CASCADE
);

-- 8. Permissões RBAC (slug-based, matching User model queries)
CREATE TABLE IF NOT EXISTS permissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS role_permissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    role_id INT NOT NULL,
    permission_id INT NOT NULL,
    FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
    FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE,
    UNIQUE KEY role_permission_unique (role_id, permission_id)
);

-- Inserir permissões padrão (apenas se não existirem)
INSERT IGNORE INTO permissions (name, slug) VALUES
('Criar Utilizadores', 'users.create'), ('Ver Utilizadores', 'users.read'),
('Editar Utilizadores', 'users.update'), ('Remover Utilizadores', 'users.delete'),
('Criar Projectos', 'projects.create'), ('Ver Projectos', 'projects.read'),
('Editar Projectos', 'projects.update'), ('Remover Projectos', 'projects.delete'),
('Criar Tarefas', 'tasks.create'), ('Ver Tarefas', 'tasks.read'),
('Editar Tarefas', 'tasks.update'), ('Criar Avaliações', 'evaluations.create'),
('Criar Documentos', 'documents.create');
";

try {
    $db->exec($sql);
    echo "Tabelas criadas com sucesso.\n";
    
    // Add columns to notifications if they don't exist
    $db->exec("
        SET @dbname = DATABASE();
        SET @tablename = 'notifications';
        SET @columnname = 'priority';
        SET @preparedStatement = (SELECT IF(
          (
            SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
            WHERE
              (table_name = @tablename)
              AND (table_schema = @dbname)
              AND (column_name = @columnname)
          ) > 0,
          'SELECT 1',
          'ALTER TABLE notifications ADD COLUMN priority ENUM(''low'', ''medium'', ''high'') DEFAULT ''medium'', ADD COLUMN link VARCHAR(255)'
        ));
        PREPARE alterIfNotExists FROM @preparedStatement;
        EXECUTE alterIfNotExists;
        DEALLOCATE PREPARE alterIfNotExists;
    ");
    echo "Alterações em notifications aplicadas.\n";
} catch (PDOException $e) {
    echo "Erro de BD: " . $e->getMessage() . "\n";
}
