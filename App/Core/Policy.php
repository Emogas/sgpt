<?php

namespace App\Core;

abstract class Policy
{
    /**
     * Verifica se a ação foi autorizada. Se não, atira uma exceção ou retorna HTTP 403.
     * @param bool $condition
     * @param string $message
     * @throws \Exception
     */
    protected static function authorize($condition, $message = 'Acesso não autorizado')
    {
        if (!$condition) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => $message]);
            exit;
        }
    }
}
