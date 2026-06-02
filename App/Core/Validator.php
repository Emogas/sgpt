<?php
namespace App\Core;

/**
 * Validator - Classe utilitária para validação de dados de entrada da API
 * Permite encadear regras de validação e retornar erros estruturados
 */
class Validator {
    private array $errors = [];
    
    /**
     * Verifica se os campos obrigatórios estão presentes e não vazios
     */
    public function required(array $data, array $fields): self {
        foreach ($fields as $field) {
            if (!isset($data[$field]) || (is_string($data[$field]) && trim($data[$field]) === '') || $data[$field] === null) {
                $this->errors[$field] = "O campo '{$field}' é obrigatório";
            }
        }
        return $this;
    }
    
    /**
     * Valida formato de email
     */
    public function email(string $value, string $field = 'email'): self {
        if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
            $this->errors[$field] = 'Formato de email inválido';
        }
        return $this;
    }
    
    /**
     * Valida comprimento mínimo de uma string
     */
    public function minLength(string $value, int $min, string $field): self {
        if (strlen($value) < $min) {
            $this->errors[$field] = "O campo '{$field}' deve ter no mínimo {$min} caracteres";
        }
        return $this;
    }

    /**
     * Valida se um valor está dentro de uma lista permitida (Enum)
     */
    public function in(mixed $value, array $allowed, string $field): self {
        if (!in_array($value, $allowed)) {
            $this->errors[$field] = "Valor inválido para o campo '{$field}'";
        }
        return $this;
    }
    
    /**
     * Verifica se houve falha na validação
     */
    public function passes(): bool { 
        return empty($this->errors); 
    }
    
    /**
     * Retorna o array de erros
     */
    public function errors(): array { 
        return $this->errors; 
    }
    
    /**
     * Interrompe a execução e responde com 422 se houver erros
     */
    public function respond(): void {
        if (!$this->passes()) {
            http_response_code(422);
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false, 
                'message' => 'Erro de validação de dados',
                'errors' => $this->errors
            ]);
            exit;
        }
    }
}
