<?php
/**
 * Script de Migração: Atribuir Alunos sem Turma à Turma "A"
 * 
 * Este script garante que:
 * 1. Existe uma turma "A" para cada curso
 * 2. Todos os alunos sem turma são atribuídos à turma "A"
 * 
 * Executar: php assign_default_class.php
 */

require_once dirname(__DIR__) . '/App/Core/Database.php';

$db = \App\Core\Database::getInstance()->getConnection();

try {
    echo "🔄 Iniciando migração de alunos sem turma...\n\n";

    // 1. Obter todos os cursos
    $stmt = $db->query("SELECT id, name FROM courses");
    $courses = $stmt->fetchAll();

    if (empty($courses)) {
        echo "⚠️  Nenhum curso encontrado no sistema.\n";
        exit(1);
    }

    echo "📚 Cursos encontrados: " . count($courses) . "\n";

    // 2. Para cada curso, garantir que existe uma turma "A"
    foreach ($courses as $course) {
        $courseId = $course['id'];
        $courseName = $course['name'];

        // Verificar se turma "A" existe para este curso
        $stmt = $db->prepare("
            SELECT id FROM classes 
            WHERE courseId = :courseId AND code LIKE '%A%' 
            LIMIT 1
        ");
        $stmt->execute(['courseId' => $courseId]);
        $existingClass = $stmt->fetch();

        if ($existingClass) {
            $classId = $existingClass['id'];
            echo "✅ Turma 'A' já existe para o curso '{$courseName}' (ID: {$classId})\n";
        } else {
            // Criar turma "A" para o curso
            $classCode = substr($courseName, 0, 3) . "-A"; // Exemplo: INF-A, ENE-A
            $stmt = $db->prepare("
                INSERT INTO classes (code, courseId, anoLectivo, turn, room, status)
                VALUES (:code, :courseId, :year, :turn, :room, :status)
            ");
            $stmt->execute([
                'code' => $classCode,
                'courseId' => $courseId,
                'year' => '2025/2026',
                'turn' => 'Matutino',
                'room' => 'A',
                'status' => 'Ativo'
            ]);
            $classId = $db->lastInsertId();
            echo "✨ Turma 'A' criada para o curso '{$courseName}' (ID: {$classId}, Código: {$classCode})\n";
        }

        // 3. Atribuir alunos do curso sem turma à turma "A"
        $stmt = $db->prepare("
            UPDATE users 
            SET turmaId = :classId 
            WHERE cursoId = :courseId 
            AND (turmaId IS NULL OR turmaId = 0)
            AND role = 'estudante'
        ");
        $result = $stmt->execute([
            'classId' => $classId,
            'courseId' => $courseId
        ]);

        $affectedRows = $stmt->rowCount();
        if ($affectedRows > 0) {
            echo "📍 {$affectedRows} aluno(s) do curso '{$courseName}' atribuído(s) à turma 'A'\n";
        } else {
            echo "ℹ️  Nenhum aluno sem turma no curso '{$courseName}'\n";
        }
    }

    echo "\n✅ Migração concluída com sucesso!\n";
    echo "📊 Resumo final:\n";

    // Mostrar estatísticas finais
    $stmt = $db->query("
        SELECT 
            c.name as courseName,
            cl.code as className,
            COUNT(u.id) as studentCount
        FROM classes cl
        JOIN courses c ON cl.courseId = c.id
        LEFT JOIN users u ON u.turmaId = cl.id AND u.role = 'estudante'
        GROUP BY cl.id
        ORDER BY c.name
    ");

    $stats = $stmt->fetchAll();
    foreach ($stats as $row) {
        echo "  - {$row['courseName']} ({$row['className']}): {$row['studentCount']} aluno(s)\n";
    }

} catch (Exception $e) {
    echo "❌ Erro: " . $e->getMessage() . "\n";
    exit(1);
}
