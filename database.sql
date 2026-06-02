-- SGPT Database Schema
CREATE DATABASE IF NOT EXISTS sgpt1 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sgpt1;

-- 1. Courses Table
CREATE TABLE IF NOT EXISTS courses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    area VARCHAR(100),
    duration VARCHAR(50)
);

-- 2. Classes Table
CREATE TABLE IF NOT EXISTS classes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50) NOT NULL,
    courseId INT,
    anoLectivo VARCHAR(20),
    turn VARCHAR(50),
    room VARCHAR(50),
    status VARCHAR(50),
    FOREIGN KEY (courseId) REFERENCES courses(id) ON DELETE CASCADE
);

-- 3. Users Table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'professor', 'estudante') NOT NULL,
    status BOOLEAN DEFAULT TRUE,
    blocked BOOLEAN DEFAULT FALSE,
    -- Personal
    birthDate DATE,
    gender ENUM('M', 'F', 'O'),
    biNumber VARCHAR(20) UNIQUE,
    phone VARCHAR(20),
    -- Professional (Professores)
    degree VARCHAR(100),
    specialty VARCHAR(100),
    function VARCHAR(100),
    -- Academic (Estudantes)
    cursoId INT,
    turmaId INT,
    role_id INT,
    student_number VARCHAR(20) UNIQUE NULL,
    anoLectivo VARCHAR(20),
    last_activity TIMESTAMP NULL DEFAULT NULL,
    FOREIGN KEY (cursoId) REFERENCES courses(id) ON DELETE SET NULL,
    FOREIGN KEY (turmaId) REFERENCES classes(id) ON DELETE SET NULL
);

-- 4. Projects Table
CREATE TABLE IF NOT EXISTS projects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    courseId INT,
    area VARCHAR(100),
    type ENUM('Individual', 'Grupo'),
    studentId INT,
    advisorId INT,
    coordinatorId INT,
    startDate DATE,
    endDate DATE,
    status VARCHAR(50),
    phases TEXT,
    scope TEXT,
    objectives TEXT,
    techStack TEXT,
    tasks TEXT,
    feedback TEXT,
    schedule TEXT,
    evaluation TEXT,
    archived BOOLEAN DEFAULT FALSE,
    FOREIGN KEY (courseId) REFERENCES courses(id) ON DELETE SET NULL,
    FOREIGN KEY (studentId) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (advisorId) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (coordinatorId) REFERENCES users(id) ON DELETE SET NULL
);

-- 4.1 Project Details (Normalized - Phase based)
CREATE TABLE IF NOT EXISTS project_phases (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    status ENUM('Pendente', 'Em Progresso', 'Concluído') DEFAULT 'Pendente',
    deadline DATE,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS project_tasks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    phase_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    status ENUM('Pendente', 'Em Progresso', 'Concluído') DEFAULT 'Pendente',
    assigned_to INT,
    FOREIGN KEY (phase_id) REFERENCES project_phases(id) ON DELETE CASCADE,
    FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL
);

-- 4.2 Standalone Tasks (Used by Task Model)
CREATE TABLE IF NOT EXISTS tasks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    projectId INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    status ENUM('todo', 'doing', 'done') DEFAULT 'todo',
    priority ENUM('low', 'medium', 'high') DEFAULT 'medium',
    assigneeId INT,
    startDate DATE,
    deadline DATE,
    parentTaskId INT,
    progress INT DEFAULT 0,
    position INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (projectId) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (assigneeId) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (parentTaskId) REFERENCES tasks(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS task_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    taskId INT NOT NULL,
    userId INT NOT NULL,
    action VARCHAR(50) NOT NULL,
    previous_state VARCHAR(50),
    new_state VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (taskId) REFERENCES tasks(id) ON DELETE CASCADE,
    FOREIGN KEY (userId) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS task_checklists (
    id INT AUTO_INCREMENT PRIMARY KEY,
    taskId INT NOT NULL,
    item VARCHAR(255) NOT NULL,
    is_done BOOLEAN DEFAULT FALSE,
    FOREIGN KEY (taskId) REFERENCES tasks(id) ON DELETE CASCADE
);

-- 4.3 Evaluations & Rubrics
CREATE TABLE IF NOT EXISTS evaluations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    projectId INT NOT NULL,
    evaluatorId INT NOT NULL,
    score DECIMAL(5,2),
    feedback TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (projectId) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (evaluatorId) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS rubrics (
    id INT AUTO_INCREMENT PRIMARY KEY,
    evaluationId INT NOT NULL,
    criterion VARCHAR(255) NOT NULL,
    score DECIMAL(5,2),
    max_score DECIMAL(5,2),
    FOREIGN KEY (evaluationId) REFERENCES evaluations(id) ON DELETE CASCADE
);

-- 5. Groups Table
CREATE TABLE IF NOT EXISTS groups (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    projectId INT,
    courseId INT,
    anoLectivo VARCHAR(20),
    FOREIGN KEY (projectId) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (courseId) REFERENCES courses(id) ON DELETE CASCADE
);

-- 6. Group Members Table
CREATE TABLE IF NOT EXISTS group_members (
    groupId INT,
    studentId INT,
    role VARCHAR(100),
    PRIMARY KEY (groupId, studentId),
    FOREIGN KEY (groupId) REFERENCES groups(id) ON DELETE CASCADE,
    FOREIGN KEY (studentId) REFERENCES users(id) ON DELETE CASCADE
);

-- 7. Notifications
CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    userId INT,
    title VARCHAR(255),
    message TEXT,
    type VARCHAR(50),
    date DATETIME DEFAULT CURRENT_TIMESTAMP,
    is_read BOOLEAN DEFAULT FALSE,
    priority ENUM('low', 'medium', 'high') DEFAULT 'low',
    expires_at DATETIME NULL DEFAULT NULL,
    is_global BOOLEAN DEFAULT FALSE,
    FOREIGN KEY (userId) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_notifications_date_read (date, is_read),
    INDEX idx_notifications_user_read (userId, is_read)
);

-- 8. Comments
CREATE TABLE IF NOT EXISTS comments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    projectId INT,
    taskId INT,
    userId INT NOT NULL,
    body TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (projectId) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (taskId) REFERENCES tasks(id) ON DELETE SET NULL,
    FOREIGN KEY (userId) REFERENCES users(id) ON DELETE CASCADE
);

-- 9. Documents
CREATE TABLE IF NOT EXISTS documents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    projectId INT NOT NULL,
    uploadedBy INT NOT NULL,
    filename VARCHAR(255) NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    mime_type VARCHAR(100),
    size INT,
    version INT DEFAULT 1,
    parent_id INT,
    submission_type ENUM('rascunho','versao_final','revisao','anexo') NOT NULL DEFAULT 'rascunho',
    notes TEXT NULL,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (projectId) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (uploadedBy) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (parent_id) REFERENCES documents(id) ON DELETE SET NULL
);

-- 10. Project Files (Old system support)
CREATE TABLE IF NOT EXISTS project_files (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    user_id INT NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    file_path TEXT NOT NULL,
    version INT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- 11. RBAC Tables
CREATE TABLE IF NOT EXISTS roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) UNIQUE NOT NULL
);

CREATE TABLE IF NOT EXISTS permissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) UNIQUE NOT NULL
);

CREATE TABLE IF NOT EXISTS role_permissions (
    role_id INT NOT NULL,
    permission_id INT NOT NULL,
    PRIMARY KEY (role_id, permission_id),
    FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
    FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
);

-- 12. Logs
CREATE TABLE IF NOT EXISTS logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    date DATETIME DEFAULT CURRENT_TIMESTAMP,
    userId INT,
    action VARCHAR(255),
    details TEXT,
    FOREIGN KEY (userId) REFERENCES users(id) ON DELETE SET NULL
);

-- 13. Settings
CREATE TABLE IF NOT EXISTS settings (
    setting_key VARCHAR(100) PRIMARY KEY,
    setting_value TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Initial Data
INSERT IGNORE INTO courses (name, area, duration)
VALUES ('Técnico de Informática', 'Tecnologia', '3 Anos'),
    ('Técnico de Energia e Instalações Elétricas', 'Energia', '3 Anos');

INSERT IGNORE INTO roles (name) VALUES ('admin'), ('professor'), ('estudante');

-- 14. Virtual Library
CREATE TABLE IF NOT EXISTS library (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    author VARCHAR(255) NULL,
    year_published YEAR NULL,
    edition VARCHAR(20) NULL,
    isbn VARCHAR(20) NULL,
    tags VARCHAR(500) NULL,
    course_area VARCHAR(100) NULL,
    file_path VARCHAR(255) NOT NULL,
    category VARCHAR(50) NOT NULL DEFAULT 'Outro',
    status ENUM('Pendente', 'Aprovado', 'Rejeitado', 'Arquivado') DEFAULT 'Pendente',
    visibility ENUM('group', 'advisor', 'public') DEFAULT 'public',
    projectId INT DEFAULT NULL,
    uploadedBy INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (projectId) REFERENCES projects(id) ON DELETE SET NULL,
    FOREIGN KEY (uploadedBy) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_library_category (category),
    INDEX idx_library_course_area (course_area)
);

-- 15. Performance Indexes
CREATE INDEX idx_projects_status ON projects(status);
CREATE INDEX idx_projects_archived ON projects(archived);
CREATE INDEX idx_tasks_status ON tasks(status);
CREATE INDEX idx_project_phases_status ON project_phases(status);
CREATE INDEX idx_project_tasks_status ON project_tasks(status);
