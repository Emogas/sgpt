<?php

/**
 * ============================================================
 * SGPT - NotificationService.php  (Service)
 * ============================================================
 * Serviço centralizado para criação e envio de notificações.
 *
 * Todos os Controllers que precisam de notificar utilizadores
 * devem usar esta classe em vez de interagir diretamente com
 * o Model Notification. Isto garante consistência e facilita
 * futuras extensões (ex: adicionar email, push notifications).
 *
 * TIPOS DE NOTIFICAÇÃO (campo 'type'):
 *   'info'    → Informação geral (ex: novo utilizador registado)
 *   'task'    → Relacionado com tarefas
 *   'project' → Atualização de projeto
 *   'chat'    → Nova mensagem/comentário
 *   'system'  → Alerta do sistema
 *   'error'   → Erro ou problema crítico
 *
 * PRIORIDADES (campo 'priority'):
 *   'low'    → Notificação rotineira (sem destaque visual)
 *   'medium' → Requer atenção do utilizador
 *   'high'   → Urgente, com possível envio de email
 *
 * EMAIL:
 *   Em ambiente de desenvolvimento/TCC, o envio de email é
 *   simulado com log em storage/logs/mail_outbox.log.
 *   Em produção, substituir sendEmail() por PHPMailer.
 * ============================================================
 */

namespace App\Services;

use App\Models\Notification;
use App\Models\User;

class NotificationService
{
    /**
     * Método central de envio de notificação a um utilizador específico.
     *
     * Todos os outros métodos desta classe chamam dispatch() internamente,
     * garantindo que a lógica de persistência está num único lugar.
     *
     * @param int    $userId      ID do utilizador destinatário
     * @param string $title       Título curto da notificação (ex: "Nova Tarefa")
     * @param string $message     Texto completo da notificação
     * @param string $type        Tipo visual ('info', 'task', 'project', 'chat', 'system', 'error')
     * @param string $priority    Prioridade ('low', 'medium', 'high')
     * @param bool   $shouldEmail Se true, envia também por email (simulado)
     * @return bool true se a notificação foi guardada com sucesso
     */
    public static function dispatch($userId, $title, $message, $type = 'info', $priority = 'low', $shouldEmail = false)
    {
        $notifModel = new Notification();
        $success = $notifModel->save([
            'userId'   => $userId,
            'title'    => $title,
            'message'  => $message,
            'type'     => $type,
            'priority' => $priority
        ]);

        // Envio de email apenas se solicitado e a notificação foi guardada
        if ($success && $shouldEmail) {
            self::sendEmail($userId, $title, $message);
        }

        return $success;
    }

    /**
     * Envia uma notificação a TODOS os administradores ativos do sistema.
     * Útil para eventos que requerem atenção administrativa.
     *
     * Exemplos de uso:
     *   - Novo utilizador registado (requer aprovação)
     *   - Documento submetido para aprovação na biblioteca
     *   - Erros críticos do sistema
     *
     * @param string $title   Título da notificação
     * @param string $message Texto da notificação
     * @param string $type    Tipo visual da notificação
     */
    public static function notifyAdmins($title, $message, $type = 'info')
    {
        $db   = \App\Core\Database::getInstance()->getConnection();
        // Obter apenas admins ativos (status = 1)
        $stmt = $db->query("SELECT id FROM users WHERE role = 'admin' AND status = 1");
        $admins = $stmt->fetchAll();

        // Enviar notificação individualmente a cada admin
        foreach ($admins as $admin) {
            self::dispatch($admin['id'], $title, $message, $type);
        }
    }

    /**
     * Envia uma notificação a todos os utilizadores de um papel (role) específico.
     * Útil para comunicados gerais (ex: aviso a todos os estudantes).
     *
     * @param string $role    Role dos destinatários ('admin', 'professor', 'estudante')
     * @param string $title   Título da notificação
     * @param string $message Texto da notificação
     * @param string $type    Tipo visual da notificação
     */
    public static function notifyByRole($role, $title, $message, $type = 'info')
    {
        $db   = \App\Core\Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT id FROM users WHERE role = :role AND status = 1");
        $stmt->execute(['role' => $role]);
        $users = $stmt->fetchAll();

        foreach ($users as $user) {
            self::dispatch($user['id'], $title, $message, $type);
        }
    }

    /**
     * Atalho simplificado para dispatch() com título genérico.
     * Mantido por compatibilidade com código legado.
     *
     * @param int    $userId  ID do utilizador destinatário
     * @param string $message Texto da notificação
     * @return bool
     */
    public static function send($userId, $message)
    {
        return self::dispatch($userId, 'Notificação', $message);
    }

    /**
     * Marca uma notificação como lida na base de dados.
     *
     * @param int $notificationId ID da notificação a marcar
     * @return bool
     */
    public static function markAsRead($notificationId)
    {
        $notifModel = new Notification();
        return $notifModel->markRead($notificationId);
    }

    /**
     * Retorna todas as notificações de um utilizador.
     *
     * @param int    $userId ID do utilizador
     * @param string $type   'all', 'unread' ou tipo específico
     * @return array Lista de notificações
     */
    public static function getUserNotifications($userId, $type = 'all')
    {
        $notifModel = new Notification();
        return $notifModel->getByUser($userId, $type);
    }

    /**
     * Notificação especializada para eventos de Tarefas.
     * Usa prioridade 'medium' por omissão (requer atenção do utilizador).
     *
     * @param int    $userId      Destinatário
     * @param string $message     Descrição da tarefa
     * @param string $title       Título (padrão: 'Nova Tarefa')
     * @param bool   $shouldEmail Enviar também por email?
     */
    public static function notifyTask($userId, $message, $title = 'Nova Tarefa', $shouldEmail = false)
    {
        return self::dispatch($userId, $title, $message, 'task', 'medium', $shouldEmail);
    }

    /**
     * Notificação especializada para atualizações de Projetos.
     *
     * @param int    $userId      Destinatário
     * @param string $message     Descrição da atualização
     * @param string $title       Título (padrão: 'Atualização de Projeto')
     * @param bool   $shouldEmail Enviar também por email?
     */
    public static function notifyProject($userId, $message, $title = 'Atualização de Projeto', $shouldEmail = false)
    {
        return self::dispatch($userId, $title, $message, 'project', 'low', $shouldEmail);
    }

    /**
     * Notificação especializada para mensagens de Chat.
     *
     * @param int    $userId      Destinatário
     * @param string $message     Conteúdo da mensagem
     * @param string $title       Título (padrão: 'Nova Mensagem')
     * @param bool   $shouldEmail Enviar também por email?
     */
    public static function notifyChat($userId, $message, $title = 'Nova Mensagem', $shouldEmail = false)
    {
        return self::dispatch($userId, $title, $message, 'chat', 'low', $shouldEmail);
    }

    /**
     * Notificação especializada para alertas do Sistema.
     * Alta prioridade → email enviado por omissão.
     *
     * @param int    $userId      Destinatário
     * @param string $message     Descrição do alerta
     * @param string $title       Título (padrão: 'Alerta de Sistema')
     * @param string $priority    'high' (padrão) ou 'medium'
     * @param bool   $shouldEmail Enviar também por email?
     */
    public static function notifySystem($userId, $message, $title = 'Alerta de Sistema', $priority = 'high', $shouldEmail = true)
    {
        $type = $priority === 'high' ? 'error' : 'system';
        return self::dispatch($userId, $title, $message, $type, $priority, $shouldEmail);
    }

    /**
     * Simulação de envio de email para ambiente de desenvolvimento/TCC.
     *
     * Em vez de enviar um email real, regista a mensagem num ficheiro
     * de log em storage/logs/mail_outbox.log para poder ser consultado.
     *
     * Em produção: substituir pelo PHPMailer ou outro cliente SMTP.
     *   composer require phpmailer/phpmailer
     *
     * @param int    $userId  ID do utilizador destinatário
     * @param string $title   Assunto do email
     * @param string $message Corpo do email
     * @return bool
     */
    private static function sendEmail($userId, $title, $message)
    {
        $userModel = new User();
        $user = $userModel->findById($userId);
        // Não enviar se o utilizador não tiver email registado
        if (!$user || !isset($user['email'])) return false;

        $to      = $user['email'];
        $subject = "[SGPT] " . $title;
        $body    = "Olá " . $user['name'] . ",\n\n" . $message . "\n\nAtenciosamente,\nEquipa SGPT";

        // Registar email simulado em ficheiro de log (substitui envio real)
        $logPath = dirname(__DIR__, 2) . '/storage/logs/mail_outbox.log';
        if (!file_exists(dirname($logPath))) mkdir(dirname($logPath), 0777, true);

        $entry = date('Y-m-d H:i:s') . " | TO: $to | SUBJECT: $subject | BODY: " . str_replace("\n", " ", $body) . "\n";
        file_put_contents($logPath, $entry, FILE_APPEND);

        return true;
    }
}
