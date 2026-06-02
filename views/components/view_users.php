            <div id="view-users" class="view-section hidden animate-fade-in">

                <!-- Cabeçalho -->
                <div class="table-container" style="margin-bottom: 1.5rem;">
                    <div style="padding: 1.25rem 1.5rem; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
                        <div>
                            <h3 style="margin:0; font-size: 1.2rem;">Gestão de Utilizadores</h3>
                            <p style="margin:0; font-size: 0.82rem; color: var(--text-muted); margin-top: 2px;">Administre contas por perfil e turma</p>
                        </div>
                        <div style="display:flex; gap: 0.75rem; align-items: center;">
                            <input type="text" id="userSearchInput" class="input-field" placeholder="🔍 Pesquisar utilizador..." style="width:220px; padding: 0.5rem 0.85rem; font-size:0.875rem;" oninput="filterUsersTable(this.value)">
                            <button class="btn btn-primary" onclick="openUserModal()" style="white-space:nowrap;">+ Novo Utilizador</button>
                        </div>
                    </div>

                    <!-- Tabs de Categoria -->
                    <div style="display: flex; gap: 0; border-bottom: 2px solid var(--border); padding: 0 1.5rem; background: var(--bg-card);">
                        <button id="tab-btn-admin" class="user-cat-tab active" onclick="switchUserTab('admin')">
                            <span>👑</span> Administradores
                            <span id="tab-count-admin" class="tab-badge">0</span>
                        </button>
                        <button id="tab-btn-professor" class="user-cat-tab" onclick="switchUserTab('professor')">
                            <span>🎓</span> Professores
                            <span id="tab-count-professor" class="tab-badge">0</span>
                        </button>
                        <button id="tab-btn-estudante" class="user-cat-tab" onclick="switchUserTab('estudante')">
                            <span>📚</span> Alunos
                            <span id="tab-count-estudante" class="tab-badge">0</span>
                        </button>
                    </div>
                </div>

                <!-- Painel: Administradores -->
                <div id="user-panel-admin" class="user-cat-panel table-container animate-fade-in">
                    <table>
                        <thead>
                            <tr>
                                <th>Nome</th>
                                <th>Email</th>
                                <th>Estado</th>
                                <th>Último Acesso</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody id="adminTableBody">
                            <tr><td colspan="5" class="text-center p-4" style="color:var(--text-muted);">A carregar...</td></tr>
                        </tbody>
                    </table>
                </div>

                <!-- Painel: Professores -->
                <div id="user-panel-professor" class="user-cat-panel table-container animate-fade-in hidden">
                    <table>
                        <thead>
                            <tr>
                                <th>Nome</th>
                                <th>Email</th>
                                <th>Especialidade</th>
                                <th>Estado</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody id="professorTableBody">
                            <tr><td colspan="5" class="text-center p-4" style="color:var(--text-muted);">A carregar...</td></tr>
                        </tbody>
                    </table>
                </div>

                <!-- Painel: Alunos (com sub-tabs de Turma) -->
                <div id="user-panel-estudante" class="user-cat-panel table-container animate-fade-in hidden">
                    <!-- Sub-tabs de Turma -->
                    <div style="padding: 0.75rem 1.5rem; border-bottom: 1px solid var(--border); display:flex; gap: 0.5rem; flex-wrap:wrap; align-items:center; background: var(--bg-body);">
                        <span style="font-size:0.8rem; font-weight:600; color:var(--text-muted); margin-right:0.5rem;">TURMA:</span>
                        <div id="turmaTabsContainer" style="display:flex; gap:0.5rem; flex-wrap:wrap;">
                            <!-- Injetado via JS -->
                        </div>
                    </div>

                    <table>
                        <thead>
                            <tr>
                                <th>Nome</th>
                                <th>Email</th>
                                <th>Nº Estudante</th>
                                <th>Turma</th>
                                <th>Curso</th>
                                <th>Estado</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody id="estudanteTableBody">
                            <tr><td colspan="7" class="text-center p-4" style="color:var(--text-muted);">A carregar...</td></tr>
                        </tbody>
                    </table>
                </div>

            </div>

            <style>
                /* ── Tabs de Categoria ─────────────────────────────── */
                .user-cat-tab {
                    background: none;
                    border: none;
                    border-bottom: 3px solid transparent;
                    padding: 0.85rem 1.25rem;
                    font-size: 0.875rem;
                    font-weight: 600;
                    color: var(--text-muted);
                    cursor: pointer;
                    display: flex;
                    align-items: center;
                    gap: 0.5rem;
                    transition: color 0.2s, border-color 0.2s;
                    margin-bottom: -2px;
                }
                .user-cat-tab:hover { color: var(--primary); }
                .user-cat-tab.active {
                    color: var(--primary);
                    border-bottom-color: var(--primary);
                }
                .tab-badge {
                    background: var(--primary);
                    color: #fff;
                    border-radius: 999px;
                    font-size: 0.7rem;
                    font-weight: 700;
                    padding: 0 6px;
                    min-width: 18px;
                    text-align: center;
                    line-height: 18px;
                }

                /* ── Sub-tabs de Turma ─────────────────────────────── */
                .turma-tab-btn {
                    background: var(--bg-card);
                    border: 1px solid var(--border);
                    border-radius: 999px;
                    padding: 0.3rem 0.9rem;
                    font-size: 0.78rem;
                    font-weight: 600;
                    cursor: pointer;
                    color: var(--text-muted);
                    transition: all 0.2s;
                }
                .turma-tab-btn:hover { border-color: var(--primary); color: var(--primary); }
                .turma-tab-btn.active {
                    background: var(--primary);
                    border-color: var(--primary);
                    color: #fff;
                }
            </style>
