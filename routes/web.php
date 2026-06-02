<?php

/**
 * ============================================================
 * SGPT - routes/web.php
 * ============================================================
 * Define as rotas de navegação Web (páginas HTML) do sistema.
 *
 * Estas rotas respondem com HTML completo (views PHP).
 * Ao contrário das rotas API, não retornam JSON.
 *
 * Rotas públicas (sem middleware):
 *   inicio, login, cadastro, loading, confirmar_saida
 *
 * Rotas protegidas por role (com middleware):
 *   admin      → apenas administradores
 *   professor  → apenas professores (e admin)
 *   estudante  → apenas estudantes (e admin)
 *
 * Se um utilizador tentar aceder a um dashboard de outro role,
 * o middleware do Router redireciona-o para o início.
 * ============================================================
 */

// ----------------------------------------------------------
// ROTAS PÚBLICAS — Acessíveis sem autenticação
// ----------------------------------------------------------
$router->add('inicio',          'HomeController@index');         // Página de login/apresentação
$router->add('login',           'HomeController@login');         // Alias de 'inicio' (compatibilidade)
$router->add('cadastro',        'HomeController@cadastro');      // Formulário de auto-registo
$router->add('loading',         'HomeController@loading');       // Ecrã de loading pós-login
$router->add('logout',          'DashboardController@logout');   // Encerrar sessão e redirecionar
$router->add('confirmar_saida', 'HomeController@confirmarSaida'); // Página de confirmação de logout

// ----------------------------------------------------------
// DASHBOARDS — Protegidos por Role
// Cada utilizador só pode aceder ao seu próprio dashboard.
// O middleware garante isso; admin pode aceder a todos.
// ----------------------------------------------------------
$router->add('admin',      'DashboardController@admin',      ['admin']);      // Painel do Administrador
$router->add('professor',  'DashboardController@professor',  ['professor']);  // Painel do Professor
$router->add('estudante',  'DashboardController@estudante',  ['estudante']);  // Painel do Estudante
