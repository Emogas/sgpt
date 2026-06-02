-- Remover a foreign key constraint atual
ALTER TABLE projects DROP FOREIGN KEY projects_ibfk_2;

-- Adicionar a nova constraint com ON DELETE SET NULL
ALTER TABLE projects ADD CONSTRAINT projects_ibfk_2 FOREIGN KEY (studentId) REFERENCES users(id) ON DELETE SET NULL;
