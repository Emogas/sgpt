<?php

/**
 * ============================================================
 * SGPT - UploadService.php  (Service)
 * ============================================================
 * Serviço utilitário para upload seguro de ficheiros.
 *
 * Centraliza toda a lógica de validação e armazenamento de
 * ficheiros, podendo ser reutilizado por qualquer Controller
 * que necessite de processar uploads (projetos, documentos...).
 *
 * SEGURANÇA implementada:
 *   1. Verificação de erro de upload PHP ($_FILES['error'])
 *   2. Limite de tamanho: máximo 10MB por ficheiro
 *   3. Whitelist de extensões permitidas
 *   4. Verificação de MIME type real via finfo (magic bytes)
 *   5. Nome do ficheiro substituído por UUID aleatório
 *      → Impede directory traversal e colisão de nomes
 *      → Evita que o nome original do utilizador seja usado
 *
 * NOTA: Este serviço é para documentos de projetos (storage/documents/).
 *       Para a Biblioteca Virtual, a lógica de upload está inline
 *       no LibraryController com validações específicas da biblioteca.
 * ============================================================
 */

namespace App\Services;

class UploadService
{
    /**
     * Extensões de ficheiro aceites para upload.
     * Comparação é feita após extração da extensão (case-insensitive).
     *
     * @var array
     */
    private $allowedExtensions = ['pdf', 'docx', 'pptx', 'xlsx', 'txt', 'png', 'jpg', 'jpeg', 'zip'];

    /**
     * MIME types aceites para upload.
     * Verificação feita pelo finfo sobre o conteúdo real do ficheiro,
     * não pelo nome — previne bypass com ficheiros renomeados.
     *
     * @var array
     */
    private $allowedMimes = [
        'application/pdf',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',  // .docx
        'application/vnd.openxmlformats-officedocument.presentationml.presentation', // .pptx
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',         // .xlsx
        'text/plain',
        'image/png',
        'image/jpeg',
        'application/zip',
        'application/x-zip-compressed'
    ];

    /**
     * Tamanho máximo permitido por upload: 10 MB (em bytes).
     * 10 * 1024 * 1024 = 10485760 bytes
     *
     * @var int
     */
    private $maxSize = 10485760;

    /**
     * Valida e guarda um ficheiro de upload de forma segura.
     *
     * Sequência de validações:
     *   1. Verificar código de erro do PHP (upload incompleto, etc.)
     *   2. Verificar tamanho do ficheiro
     *   3. Verificar extensão (whitelist)
     *   4. Verificar MIME type real (finfo magic bytes)
     *   5. Gerar UUID para nome do ficheiro
     *   6. Criar diretório de destino se necessário
     *   7. Mover ficheiro do diretório temporário para destino
     *
     * @param array  $file           Array $_FILES['campo'] com erro, tmp_name, size, name
     * @param string $destinationDir Diretório absoluto de destino (ex: storage/documents/)
     * @return array Informações do ficheiro guardado:
     *   - 'originalName' → Nome original sanitizado
     *   - 'savedName'    → Nome UUID gerado (ex: a1b2c3...uuid.pdf)
     *   - 'path'         → Caminho absoluto completo no servidor
     *   - 'size'         → Tamanho em bytes
     *   - 'extension'    → Extensão do ficheiro (ex: 'pdf')
     *   - 'mime'         → MIME type real detetado
     * @throws \Exception Em caso de falha em qualquer validação ou no armazenamento
     */
    public function handleUpload($file, $destinationDir)
    {
        // Passo 1: Verificar se o upload não teve erros de transferência PHP
        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new \Exception('Erro no upload do ficheiro.');
        }

        // Passo 2: Verificar tamanho máximo (10MB)
        if ($file['size'] > $this->maxSize) {
            throw new \Exception('O ficheiro excede o tamanho máximo permitido (10MB).');
        }

        // Passo 3: Verificar extensão do nome do ficheiro contra whitelist
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, $this->allowedExtensions)) {
            throw new \Exception('Extensão de ficheiro não permitida.');
        }

        // Passo 4: Verificar MIME type REAL do conteúdo do ficheiro
        // (não confiar apenas na extensão fornecida pelo utilizador)
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime  = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if (!in_array($mime, $this->allowedMimes)) {
            throw new \Exception('Tipo de ficheiro (MIME) não permitido ou inválido.');
        }

        // Passo 5: Gerar nome UUID aleatório (32 bytes hex = 64 caracteres)
        // Substitui o nome original para evitar: directory traversal, conflitos e exposição de nomes
        $uuid        = bin2hex(random_bytes(16));
        $newFilename = $uuid . '.' . $extension;

        // Passo 6: Criar diretório de destino se não existir
        if (!is_dir($destinationDir)) {
            mkdir($destinationDir, 0755, true);
        }

        $destinationPath = rtrim($destinationDir, '/') . '/' . $newFilename;

        // Passo 7: Mover do diretório temporário do PHP para o destino final
        // move_uploaded_file() verifica se o ficheiro foi realmente uploaded via HTTP
        if (!move_uploaded_file($file['tmp_name'], $destinationPath)) {
            throw new \Exception('Falha ao guardar o ficheiro no disco.');
        }

        // Retornar metadados do ficheiro guardado para registo na BD
        return [
            'originalName' => htmlspecialchars($file['name'], ENT_QUOTES, 'UTF-8'), // Nome original sanitizado
            'savedName'    => $newFilename,       // Nome UUID gerado no servidor
            'path'         => $destinationPath,   // Caminho absoluto completo
            'size'         => $file['size'],      // Tamanho em bytes
            'extension'    => $extension,         // Extensão (ex: 'pdf')
            'mime'         => $mime               // MIME type real detetado
        ];
    }
}
