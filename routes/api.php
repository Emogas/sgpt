<?php

/**
 * ============================================================
 * SGPT - routes/api.php
 * ============================================================
 * Define TODAS as rotas da API REST do sistema.
 *
 * Formato de registo:
 *   $router->add('api/caminho', 'Controller@método', ['middleware']);
 *
 * Middlewares disponíveis:
 *   ['auth']      → qualquer utilizador autenticado
 *   ['admin']     → apenas administradores
 *   ['professor'] → professores (e admin)
 *   ['estudante'] → estudantes (e admin)
 *   ['admin', 'professor'] → admin OU professor
 *
 * Convenção de nomes:
 *   GET  api/recursos       → listar (list)
 *   POST api/recurso/save   → criar ou atualizar
 *   POST api/recurso/delete → eliminar (body com {id})
 *   POST api/recurso/approve → moderar/aprovar
 *
 * Todas as rotas API respondem com Content-Type: application/json
 * ============================================================
 */

// ----------------------------------------------------------
// AUTENTICAÇÃO
// Rotas públicas (sem middleware) — acessíveis sem sessão
// ----------------------------------------------------------
$router->add('api/auth/login',    'AuthController@login');    // POST: Login com email+password
$router->add('api/auth/register', 'AuthController@register'); // POST: Auto-registo de estudante

// ----------------------------------------------------------
// ESTATÍSTICAS E LOGS DE AUDITORIA
// ----------------------------------------------------------
$router->add('api/stats',    'DashboardController@dashboardStats', ['auth']);  // GET: Métricas do dashboard
$router->add('api/logs',     'LogController@listLogs',             ['admin']); // GET: Logs de auditoria
$router->add('api/log/add',  'LogController@addLog',               ['auth']);  // POST: Registar ação no log

// ----------------------------------------------------------
// GESTÃO DE UTILIZADORES
// Apenas o Admin pode criar, aprovar ou eliminar utilizadores
// ----------------------------------------------------------
$router->add('api/users',             'UserController@listUsers',    ['admin']); // GET: Listar todos os utilizadores
$router->add('api/user/save',         'UserController@saveUser',     ['admin']); // POST: Criar ou editar utilizador
$router->add('api/user/approve',      'UserController@approveUser',  ['admin']); // POST: Ativar/bloquear conta
$router->add('api/user/delete',       'UserController@deleteUser',   ['admin']); // POST: Eliminar utilizador
$router->add('api/user/block',        'UserController@blockUser',    ['admin']); // POST: Bloquear/desbloquear utilizador
$router->add('api/settings/profile/save', 'UserController@saveProfile', ['auth']); // POST: Editar perfil próprio

// ----------------------------------------------------------
// CURSOS E TURMAS
// Leitura pública (para formulário de registo); escrita só Admin
// ----------------------------------------------------------
$router->add('api/courses',       'CourseController@listCourses', []);        // GET: Listar cursos (público)
$router->add('api/course/save',   'CourseController@saveCourse',  ['admin']); // POST: Criar/editar curso
$router->add('api/course/delete', 'CourseController@deleteCourse',['admin']); // POST: Eliminar curso
$router->add('api/classes',       'CourseController@listClasses', []);        // GET: Listar turmas (público)
$router->add('api/class/save',    'CourseController@saveClass',   ['admin']); // POST: Criar/editar turma
$router->add('api/class/delete',  'CourseController@deleteClass', ['admin']); // POST: Eliminar turma

// ----------------------------------------------------------
// PROJETOS ACADÉMICOS
// ----------------------------------------------------------
$router->add('api/projects',        'ProjectController@listProjects',      ['auth']);               // GET: Listar projetos acessíveis ao utilizador
$router->add('api/project/save',    'ProjectController@saveProject',       ['auth']);               // POST: Criar ou atualizar projeto
$router->add('api/project/delete',  'ProjectController@deleteProject',     ['admin', 'professor']); // POST: Eliminar projeto
$router->add('api/project/upload',  'ProjectController@uploadProjectFile', ['auth']);               // POST: Upload de ficheiro de entrega
$router->add('api/project/clone',   'ProjectController@cloneProject',      ['admin', 'professor']); // POST: Duplicar projeto como template

// ----------------------------------------------------------
// GRUPOS DE TRABALHO
// ----------------------------------------------------------
$router->add('api/groups',           'GroupController@listGroups',      ['auth']); // GET: Listar grupos
$router->add('api/group/save',       'GroupController@saveGroup',       ['auth']); // POST: Criar/editar grupo
$router->add('api/group/distribute', 'GroupController@distributeGroups',['auth']); // POST: Distribuição automática
$router->add('api/group/delete',     'GroupController@deleteGroup',     ['auth']); // POST: Eliminar grupo

// ----------------------------------------------------------
// SISTEMA DE NOTIFICAÇÕES
// ----------------------------------------------------------
$router->add('api/notifications',          'NotificationController@listNotifications',      ['auth']);  // GET: Listar notificações do utilizador
$router->add('api/notification/save',      'NotificationController@saveNotification',       ['auth']);  // POST: Enviar notificação (admin/prof)
$router->add('api/notifications/read',     'NotificationController@markNotificationAsRead', ['auth']);  // POST: Marcar como lida
$router->add('api/notifications/read-all', 'NotificationController@markAllNotificationsRead',['auth']); // POST: Marcar todas como lidas
$router->add('api/notifications/clear',    'NotificationController@clearNotifications',     ['auth']);  // POST: Limpar todo o histórico de notificações
$router->add('api/notifications/prune',    'NotificationController@pruneNotifications',     ['admin']); // POST: Limpar notificações antigas
$router->add('api/notification/delete',    'NotificationController@deleteNotification',     ['auth']);  // POST: Eliminar notificação específica

// ----------------------------------------------------------
// CONFIGURAÇÕES DO SISTEMA
// ----------------------------------------------------------
$router->add('api/settings/save', 'ConfigController@saveSettings', ['admin']); // POST: Guardar configurações globais

// ----------------------------------------------------------
// TAREFAS (KANBAN / GANTT)
// ----------------------------------------------------------
$router->add('api/tasks/all',          'TaskController@listAllTasks',    ['auth']); // GET: Todas as tarefas (admin)
$router->add('api/tasks',              'TaskController@listTasks',        ['auth']); // GET: Tarefas do utilizador
$router->add('api/tasks/project',      'TaskController@getProjectTasks',  ['auth']); // GET: Tarefas de um projeto
$router->add('api/tasks/history',      'TaskController@getTaskHistory',   ['auth']); // GET: Histórico de alterações
$router->add('api/task/save',          'TaskController@saveTask',         ['auth']); // POST: Criar/editar tarefa
$router->add('api/task/status/update', 'TaskController@updateTaskStatus', ['auth']); // POST: Atualizar estado (Kanban drag)
$router->add('api/task/delete',        'TaskController@deleteTask',       ['auth']); // POST: Eliminar tarefa
$router->add('api/kanban',             'TaskController@getKanban',        ['auth']); // GET: Estrutura Kanban por colunas

// ----------------------------------------------------------
// COMENTÁRIOS / CHAT DE PROJETO
// ----------------------------------------------------------
$router->add('api/comments',       'CommentController@listComments',  ['auth']); // GET: Listar comentários de um projeto
$router->add('api/comment/save',   'CommentController@saveComment',   ['auth']); // POST: Adicionar comentário
$router->add('api/comment/delete', 'CommentController@deleteComment', ['auth']); // POST: Eliminar comentário

// ----------------------------------------------------------
// DOCUMENTOS DE ENTREGA (uploads dos projetos)
// Distintos da Biblioteca Virtual — são entregas académicas privadas
// ----------------------------------------------------------
$router->add('api/documents',          'DocumentController@listDocuments',   ['auth']); // GET: Listar documentos de um projeto
$router->add('api/document/upload',    'DocumentController@uploadDocument',  ['auth']); // POST: Fazer upload de entrega
$router->add('api/document/download',  'DocumentController@downloadDocument',['auth']); // GET: Descarregar documento
$router->add('api/document/delete',    'DocumentController@deleteDocument',  ['auth']); // POST: Eliminar documento

// ----------------------------------------------------------
// RELATÓRIOS
// ----------------------------------------------------------
$router->add('api/project/report', 'ReportController@generateProjectReport', ['auth']); // GET: Gerar relatório PDF do projeto

// ----------------------------------------------------------
// AVALIAÇÕES ACADÉMICAS
// ----------------------------------------------------------
$router->add('api/evaluation/save', 'ProjectController@saveEvaluation', ['admin', 'professor']); // POST: Registar nota/avaliação

// ----------------------------------------------------------
// BIBLIOTECA VIRTUAL
// Sistema de publicação e moderação de documentos académicos
// ----------------------------------------------------------
$router->add('api/library',          'LibraryController@list',     ['auth']); // GET: Listar documentos (filtrado por permissão)
$router->add('api/library/upload',   'LibraryController@upload',   ['auth']); // POST: Publicar novo documento
$router->add('api/library/delete',   'LibraryController@delete',   ['auth']); // POST: Eliminar documento (com verificação de posse)
$router->add('api/library/download', 'LibraryController@download', ['auth']); // GET: Descarregar documento (com verificação de acesso)
$router->add('api/library/view',     'LibraryController@view',     ['auth']); // GET: Visualizar inline (PDF, imagens)
$router->add('api/library/approve',  'LibraryController@approve',  ['auth']); // POST: Aprovar/rejeitar documento (apenas admin)
