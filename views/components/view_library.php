            <div id="view-library" class="view-section hidden animate-fade-in">
                <div class="header-section mb-4" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
                    <div>
                        <h2>🏛️ Biblioteca Virtual</h2>
                        <p>Aceda a manuais, normas e projectos aprovados da instituição.</p>
                    </div>
                    <button class="btn btn-primary" onclick="openLibraryUploadModal()">+ Publicar Documento</button>
                </div>

                <div class="library-filters mb-4">
                    <button class="btn btn-outline active" onclick="Utils.loadLibrary('all')">Todos</button>
                    <button class="btn btn-outline" onclick="Utils.loadLibrary('Projeto')">Projectos</button>
                    <button class="btn btn-outline" onclick="Utils.loadLibrary('TCC')">TCC</button>
                    <button class="btn btn-outline" onclick="Utils.loadLibrary('Trabalho')">Trabalhos</button>
                    <button class="btn btn-outline" onclick="Utils.loadLibrary('Manual')">Manuais</button>
                    <button class="btn btn-outline" onclick="Utils.loadLibrary('Norma')">Normas</button>
                    <button class="btn btn-outline" onclick="Utils.loadLibrary('Outro')">Outros</button>
                    <?php if(isset($_SESSION['user']) && $_SESSION['user']['role'] === 'admin'): ?>
                    <button class="btn btn-outline" onclick="Utils.loadLibrary('all', 'Pendente')" style="border-color: var(--warning); color: var(--warning);">Aprovações</button>
                    <?php endif; ?>
                </div>

                <div id="library-grid" class="library-grid">
                    <!-- Carregado via JS -->
                </div>
            </div>
