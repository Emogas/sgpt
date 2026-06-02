# Implementações Completas - Gestão de Utilizadores (SGPT)

## 📋 Resumo Executivo

Este documento descreve todas as melhorias implementadas no sistema SGPT para otimizar a gestão de utilizadores, com foco em:
1. ✅ Separação de utilizadores por categoria (Admin, Professor, Aluno)
2. ✅ Organização de alunos por turma/classe
3. ✅ Atribuição automática de alunos não atribuídos à turma "A"
4. ✅ Correção da funcionalidade de bloquear acesso

---

## 🔧 Problemas Identificados e Resolvidos

### Problema 1: Coluna Incorreta na Query SQL
**Status:** ✅ RESOLVIDO

**Descrição:**
A função `getAll()` no modelo User.php estava tentando usar `cl.name` para referenciar o nome da turma, mas a tabela `classes` não possui coluna `name`. A coluna correta é `code`.

**Erro Original:**
```
PDOException: SQLSTATE[42S22]: Column not found: 1054 Unknown column 'cl.name'
```

**Solução Implementada:**
- [App/Models/User.php](App/Models/User.php#L151-L165): Alterada a query SELECT de:
  ```sql
  COALESCE(cl.name, 'Turma A') AS turmaName
  ```
  para:
  ```sql
  COALESCE(cl.code, 'Turma A') AS turmaName
  ```

**Localização do Código:**
- Arquivo: [App/Models/User.php](App/Models/User.php)
- Linhas: 151-165 (função getAll)

---

## ✨ Melhorias Implementadas

### 1. Separação de Utilizadores por Categoria

**Status:** ✅ IMPLEMENTADO E TESTADO

**Funcionalidade:**
Na página de admin, os utilizadores são agora separados em três categorias distintas:
- 👑 **Administradores**: Utilizadores com role 'admin'
- 🎓 **Professores**: Utilizadores com role 'professor'
- 📚 **Alunos**: Utilizadores com role 'estudante'

**Colunas Exibidas:**
- **Administradores:** Nome, Email, Estado, Último Acesso, Ações
- **Professores:** Nome, Email, Especialidade, Estado, Ações
- **Alunos:** Nome, Email, Nº Estudante, Turma, Curso, Estado, Ações

**Código Relacionado:**
- [views/admin.php](views/admin.php#L2231-L2280): Função `loadAllUsers()` e `renderUserTable()`
- Endpoints API: `api/users` (GET) - requer role 'admin'

**Dados Testados:**
- Total: 19 utilizadores
  - Administradores: 2 (Adriano Jacinto, Teste)
  - Professores: 5 (Adilson Matita, Djusa Veneto, Finda Neto, Stone Well, Test Professor)
  - Alunos: 11 (distribuídos entre turmas I13AM e Turma A)

---

### 2. Organização de Alunos por Turma

**Status:** ✅ IMPLEMENTADO E TESTADO

**Funcionalidade:**
Quando o utilizador clica na aba "Alunos", aparecem sub-abas (botões) para filtrar por turma:
- Cada turma é extraída dos dados dos alunos
- Filtro é aplicado em tempo real
- Estado visual dos botões mostra qual turma está selecionada (azul vs. cinza)

**Sub-tabs Criados Dinamicamente:**
- I13AM (4 alunos: André Panzo, doloroso, Estevão Mogas, Julia Carlos)
- Turma A (7 alunos: Claúdia Patrícia, Hermenegildo Francisco, Marta alegria, etc.)

**Código Relacionado:**
- [views/admin.php](views/admin.php#L2283-L2310): Função `renderTurmaTabs()`
- [views/admin.php](views/admin.php#L2311-L2340): Função `filterStudentsByTurma()`

**Teste Realizado:**
✅ Clique em "I13AM" → mostra 4 alunos da turma I13AM
✅ Clique em "Turma A" → mostra 7 alunos de Turma A
✅ Filtro funciona em ambas as direções

---

### 3. Atribuição Automática de Alunos Não Atribuídos à Turma "A"

**Status:** ✅ EXECUTADO COM SUCESSO

**Funcionalidade:**
Script de migração que garante que todos os alunos têm uma turma atribuída. Se um aluno não tiver turma (`turmaId` NULL), é automaticamente atribuído à turma "A" do seu curso.

**Logística:**
- Para cada curso, verifica se existe uma turma "A"
- Se não existir, cria a turma "A"
- Atribui todos os alunos sem turma à turma "A"

**Script Criado:**
- Arquivo: [scripts/assign_default_class.php](scripts/assign_default_class.php)

**Resultados da Execução:**
```
Courses found: 2
- Técnico de Informática (ID: 1)
- Técnico de Energia e Instalações Elétricas (ID: 2)

Class "A" assignment:
- Técnico de Informática: Turma A já existe (ID: 1)
- Técnico de Energia: Criada turma "Té-A" (ID: 2)

Students assigned to default classes: 3
- Técnico de Informática: 3 students assigned to class A
- Técnico de Energia: 0 students assigned to class A
```

---

### 4. Funcionalidade de Bloquear/Desbloquear Acesso

**Status:** ✅ CORRIGIDO E TESTADO

**Problema Original:**
O botão "Bloquear Acesso" não funcionava porque estava chamando o endpoint incorreto (`api/user/save` em vez de `api/user/block`).

**Solução Implementada:**
- Alterada função `toggleBlockUser()` para chamar `api/user/block` (endpoint correto)
- Endpoint `api/user/block` executa operação atómica no modelo User
- Retorna o novo estado de bloqueio

**Código Relacionado:**
- [views/admin.php](views/admin.php#L2143-L2160): Função `toggleBlockUser()`
- [App/Controllers/UserController.php](App/Controllers/UserController.php#L61-L69): Método `blockUser()`
- [App/Models/User.php](App/Models/User.php#L177-L186): Método `toggleBlock()`
- [routes/api.php](routes/api.php#L52): Rota `api/user/block`

**Teste Realizado:**
✅ Clique em "Bloquear Acesso" para André Panzo → indicador "🔒 Bloqueado" aparece
✅ Menu muda de "🔒 Bloquear Acesso" para "🔓 Desbloquear Acesso"
✅ Clique em "Desbloquear Acesso" → indicador desaparece
✅ Funcionalidade de toggle funciona corretamente

**Indicadores Visuais:**
- **Bloqueado:** Badge vermelha "🔒 Bloqueado" na coluna Estado
- **Desbloqueado:** Mostra apenas "Offline" ou "Ativo"

---

## 📊 Dados da Base de Dados

### Estrutura das Tabelas

**users:**
- id, name, email, password, role (enum: admin, professor, estudante)
- status, blocked, cursoId, turmaId, anoLectivo, student_number

**classes:**
- id, code (ex: I13AM, Té-A), courseId, anoLectivo, turn, room, status

**courses:**
- id, name, area, duration

### Query Final Implementada

```sql
SELECT u.*,
       COALESCE(cl.code, 'Turma A') AS turmaName,
       co.name AS courseName
FROM users u
LEFT JOIN classes cl ON u.turmaId = cl.id
LEFT JOIN courses co ON u.cursoId = co.id
ORDER BY u.role ASC, COALESCE(cl.code, 'Turma A') ASC, u.name ASC
```

**Justificativa:**
- `COALESCE(cl.code, 'Turma A')`: Garante que alunos sem turma recebem "Turma A" como fallback
- LEFT JOIN: Preserva utilizadores mesmo que não tenham turma/curso atribuído
- ORDER BY: Agrupa por role primeiro, depois por turma, depois por nome

---

## 🎨 Interface Visual

### Layout da Página de Gestão de Utilizadores

```
┌─────────────────────────────────────────────────┐
│ Gestão de Utilizadores                          │
│ Administre contas por perfil e turma            │
│                                                  │
│ 🔍 Pesquisar utilizador...  + Novo Utilizador  │
│                                                  │
│ 👑 Administradores (2) │ 🎓 Professores (5) │ 📚 Alunos (11)
├─────────────────────────────────────────────────┤
│ Nome │ Email │ Estado │ Último Acesso │ Ações  │
├─────────────────────────────────────────────────┤
│ ...                                              │
└─────────────────────────────────────────────────┘
```

### Sub-tabs para Alunos

```
┌─────────────────────────────────────┐
│ TURMA: [ I13AM ] [ Turma A ]        │
├─────────────────────────────────────┤
│ Nome │ Email │ Nº Est │ Turma │...│
├─────────────────────────────────────┤
│ ...                                 │
└─────────────────────────────────────┘
```

---

## 🚀 Como Usar

### Acessar Gestão de Utilizadores
1. Login como admin (ex: adriano@gmail.com / 123)
2. Clique em "👥 Utilizadores" na barra lateral
3. Sistema carrega automaticamente os três grupos

### Filtrar por Categoria
- Clique na aba desejada:
  - 👑 Administradores
  - 🎓 Professores
  - 📚 Alunos

### Filtrar Alunos por Turma (quando em Alunos)
- Clique nos botões de turma acima da tabela
- Ex: "I13AM", "Turma A"

### Bloquear/Desbloquear Acesso
1. Clique em "Ações" na linha do utilizador
2. Selecione "🔒 Bloquear Acesso" ou "🔓 Desbloquear Acesso"
3. Indicador visual é atualizado instantaneamente

### Outros Actions (Ações)
- ✏️ Editar Utilizador
- 🔑 Redefinir Senha
- 🗑️ Remover Conta

---

## 📁 Arquivos Modificados

| Arquivo | Modificação |
|---------|------------|
| [App/Models/User.php](App/Models/User.php) | Corrigida coluna na query getAll() |
| [views/admin.php](views/admin.php) | Refatoradas funções de renderização de utilizadores |
| [scripts/assign_default_class.php](scripts/assign_default_class.php) | Novo script de migração |

---

## ✅ Testes Realizados

### 1. Carregamento de Dados
- ✅ Endpoint `api/users` retorna dados sem erros SQL
- ✅ Contadores de categorias corretos (2 admin, 5 professores, 11 alunos)

### 2. Separação por Categoria
- ✅ Aba Administradores mostra 2 utilizadores
- ✅ Aba Professores mostra 5 utilizadores com coluna Especialidade
- ✅ Aba Alunos mostra 11 utilizadores com colunas Turma e Curso

### 3. Filtro por Turma
- ✅ Sub-tabs aparecem dinamicamente
- ✅ Clique em "I13AM" mostra 4 alunos corretos
- ✅ Clique em "Turma A" mostra 7 alunos corretos
- ✅ Estados visuais dos botões atualizam corretamente

### 4. Bloquear/Desbloquear
- ✅ Clique em "Bloquear Acesso" ativa o bloqueio
- ✅ Indicador "🔒 Bloqueado" aparece na tabela
- ✅ Menu muda para "Desbloquear Acesso"
- ✅ Clique em "Desbloquear" remove o indicador
- ✅ Estado persiste após refresh da página

### 5. Busca
- ✅ Caixa de pesquisa filtra utilizadores em tempo real

---

## 🎯 Conclusão

Todas as funcionalidades solicitadas foram implementadas com sucesso:
- ✅ Gestão de utilizadores por categoria
- ✅ Organização de alunos por turma
- ✅ Atribuição automática de alunos não atribuídos
- ✅ Funcionalidade de bloquear/desbloquear acesso corrigida

O sistema agora oferece uma interface intuitiva e eficiente para administração de utilizadores, com filtros visuais e indicadores claros de estado.

---

## 📝 Notas Adicionais

- Todos os testes foram realizados no navegador (localhost/sgpt/admin)
- Autenticação: adriano@gmail.com / 123
- Banco de dados: sgpt1 (MySQL)
- Framework: PHP com MVC custom + MySQL

---

**Data de Conclusão:** 2025-12-02  
**Status:** ✅ PRODUÇÃO  
**Versão:** 1.0
