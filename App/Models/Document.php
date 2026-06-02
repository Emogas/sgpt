<?php
namespace App\Models;

use App\Core\Database;

class Document {
    private $db;
    const UPLOAD_DIR = __DIR__ . '/../../storage/documents/';
    const ALLOWED_TYPES = ['application/pdf', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/x-zip-compressed', 'application/msword'];
    const MAX_SIZE = 50 * 1024 * 1024; // 50MB

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    private static function validateMimeType(string $tmpPath): ?string
    {
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $realMime = $finfo->file($tmpPath);
        
        $allowedMimes = [
            'application/pdf',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/zip',
            'application/x-zip-compressed',
            'application/msword',
        ];
        
        return in_array($realMime, $allowedMimes) ? $realMime : null;
    }

    public function upload(array $file, int $projectId, int $userId, ?int $parentId = null, string $submissionType = 'rascunho', string $notes = null): array {
        if ($file['error'] !== UPLOAD_ERR_OK) return ['success' => false, 'error' => 'Erro no upload'];
        if ($file['size'] > self::MAX_SIZE) return ['success' => false, 'error' => 'Ficheiro demasiado grande (max 50MB)'];
        
        $realMime = self::validateMimeType($file['tmp_name']);
        if (!$realMime) return ['success' => false, 'error' => 'Tipo de ficheiro não permitido'];

        $version = 1;
        if ($parentId) {
            $stmt = $this->db->prepare("SELECT MAX(version) FROM documents WHERE parent_id=? OR id=?");
            $stmt->execute([$parentId, $parentId]);
            $version = (int)$stmt->fetchColumn() + 1;
        }

        $extMap = [
            'application/pdf' => 'pdf',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
            'application/zip' => 'zip',
            'application/x-zip-compressed' => 'zip',
            'application/msword' => 'doc',
        ];
        $safeExt = $extMap[$realMime] ?? 'bin';
        $storedName = uniqid("doc_", true) . '.' . $safeExt;
        $destPath = self::UPLOAD_DIR . $storedName;

        if (!move_uploaded_file($file['tmp_name'], $destPath)) {
            return ['success' => false, 'error' => 'Falha ao mover ficheiro'];
        }

        $stmt = $this->db->prepare(
            "INSERT INTO documents (projectId, uploadedBy, filename, original_name, mime_type, size, version, parent_id, submission_type, notes)
             VALUES (?,?,?,?,?,?,?,?,?,?)"
        );
        $stmt->execute([$projectId, $userId, $storedName, $file['name'], $realMime, $file['size'], $version, $parentId, $submissionType, $notes]);
        
        return ['success' => true, 'id' => $this->db->lastInsertId(), 'version' => $version];
    }

    public function getByProject(int $projectId): array {
        $stmt = $this->db->prepare(
            "SELECT d.*, u.name as uploaderName 
             FROM documents d JOIN users u ON d.uploadedBy = u.id
             WHERE d.projectId = ? ORDER BY d.uploaded_at DESC"
        );
        $stmt->execute([$projectId]);
        return $stmt->fetchAll();
    }

    public function getFilePath(int $id): ?string {
        $stmt = $this->db->prepare("SELECT filename FROM documents WHERE id=?");
        $stmt->execute([$id]);
        $doc = $stmt->fetch();
        return $doc ? self::UPLOAD_DIR . $doc['filename'] : null;
    }
}
