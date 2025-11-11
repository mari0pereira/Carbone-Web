let currentTab = 'bicicleta';
let currentPage = 1;
let rowsPerPage = 5;
let currentModalId = null;
let currentModalType = null;

let bicicletaData = [];
let userData = [];
let pedidosData = [];
let reembolsosData = [];

// Inicializa o dashboard
document.addEventListener('DOMContentLoaded', function() {
    setupEventListeners();
    loadFirebaseData(); 
    renderTable();
    updatePagination();
});

function setupEventListeners() {
    document.querySelectorAll('.nav-item').forEach(item => {
        item.addEventListener('click', function() {
            const tab = this.getAttribute('data-tab');
            switchTab(tab);
        });
    });

    const criarBtn = document.querySelector('.criar-btn');
    if (criarBtn) {
        criarBtn.addEventListener('click', abrirModalCriacao);
    }

    const firstPag = document.getElementById('first-pag');
    const prevPag = document.getElementById('prev-pag');
    const nextPag = document.getElementById('next-pag');
    const lastPag = document.getElementById('last-pag');
    const rowsPorPag = document.getElementById('rows-por-pag');
    
    if (firstPag) firstPag.addEventListener('click', () => goToPage(1));
    if (prevPag) prevPag.addEventListener('click', () => goToPage(currentPage - 1));
    if (nextPag) nextPag.addEventListener('click', () => goToPage(currentPage + 1));
    if (lastPag) lastPag.addEventListener('click', () => goToPage(getMaxPages()));
    
    if (rowsPorPag) {
        rowsPorPag.addEventListener('change', function() {
            rowsPerPage = parseInt(this.value);
            currentPage = 1;
            renderTable();
            updatePagination();
        });
    }

    const editForm = document.getElementById('edit-form');
    if (editForm) {
        editForm.addEventListener('submit', function(e) {
            e.preventDefault();
            if (currentTab === 'bicicleta') {   
                salvarBicicletaModal();
            } else {
                salvarUserModal();
            }
        });
    }

    // Fechar modal ao clicar fora
    const editModal = document.getElementById('edit-guia');
    if (editModal) {
        editModal.addEventListener('click', function(e) {
            if (e.target === this) {
                fecharModal();
            }
        });
    }
}

function switchTab(tab) {
    currentTab = tab;
    currentPage = 1;
    
    document.querySelectorAll('.nav-item').forEach(item => {
        item.classList.remove('active');
    });
    document.querySelector(`[data-tab="${tab}"]`).classList.add('active');
    
    const criarBtn = document.getElementById('criar-btn');
    
    let pageTitle = '';
    if (tab === 'bicicleta') {
        pageTitle = 'Bicicleta';
        criarBtn.style.display = 'block';
    } else if (tab === 'usuarios') {
        pageTitle = 'Usuários';
        criarBtn.style.display = 'block';
    } else if (tab === 'pedidos') {
        pageTitle = 'Pedidos';
        criarBtn.style.display = 'none';
        if (pedidosData.length === 0) {
            loadPedidosFromFirebase();
        }
    } else if (tab === 'reembolsos') {
        pageTitle = 'Reembolsos';
        criarBtn.style.display = 'none';
        if (reembolsosData.length === 0) {
            loadReembolsosFromFirebase();
        }
    }
    
    document.getElementById('title-header').textContent = pageTitle;
    document.getElementById('breadcrumb-bar').textContent = `/${pageTitle.toLowerCase()}`;
    
    if (tab === 'usuarios' && userData.length === 0) {
        loadUserDataFromFirebase();
    }
    
    renderTable();
    updatePagination();
}

function renderTable() {
    const tableBody = document.getElementById('table-body');
    let data = [];
    
    if (currentTab === 'bicicleta') {
        data = bicicletaData;
    } else if (currentTab === 'usuarios') {
        data = userData;
    } else if (currentTab === 'pedidos') {
        data = pedidosData;
    } else if (currentTab === 'reembolsos') {
        data = reembolsosData;
    }
    
    const startIndex = (currentPage - 1) * rowsPerPage;
    const endIndex = startIndex + rowsPerPage;
    const paginatedData = data.slice(startIndex, endIndex);
    
    tableBody.innerHTML = '';
    
    updateTableHeaders();
    
    paginatedData.forEach(item => {
        const row = document.createElement('tr');
        
        if (currentTab === 'bicicleta') {
            row.innerHTML = `
                <td class="celula-id">${item.id}</td>
                <td class="celula-nome">${item.nome || 'N/A'}</td>
                <td class="celula-preco">${item.preco || 'N/A'}</td>
                <td class="celula-categoria">${item.categoria || 'N/A'}</td>
                <td class="celula-descricao">${item.descricao || 'N/A'}</td>
                <td class="celula-acoes">
                    <div class="botoes-acoes">
                        <button class="btn-acao" onclick="openEditModal('${item.id}', 'bicicleta')" title="Editar">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="btn-acao btn-excluir" onclick="deleteItem('${item.id}', 'bicicleta')" title="Excluir">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </td>
            `;
        } else if (currentTab === 'usuarios') {
            const tipoFormatado = formatarTipoUsuario(item.tipo);
            
            row.innerHTML = `
                <td class="celula-id">${item.id}</td>
                <td class="celula-nome">${item.nome || 'N/A'}</td>
                <td class="celula-email">${item.email || 'N/A'}</td>
                <td class="celula-tipo">${tipoFormatado}</td>
                <td class="celula-telefone">${item.telefone || 'N/A'}</td>
                <td class="celula-acoes">
                    <div class="botoes-acoes">
                        <button class="btn-acao" onclick="openEditModal('${item.id}', 'user')" title="Editar">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="btn-acao btn-excluir" onclick="deleteItem('${item.id}', 'user')" title="Excluir">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </td>
            `;
        } else if (currentTab === 'pedidos') {
            const dataFormatada = item.data_criacao 
                ? new Date(item.data_criacao).toLocaleDateString('pt-BR')
                : 'N/A';
            const totalFormatado = typeof item.total === 'number' 
                ? `R$ ${item.total.toFixed(2).replace('.', ',')}`
                : item.total || 'R$ 0,00';
            const itensTexto = Array.isArray(item.carrinho) && item.carrinho.length > 0
                ? item.carrinho.map(i => i.name || i.nome || 'Produto').join(', ')
                : 'Nenhum item';
            
            row.innerHTML = `
                <td class="celula-id">${item.id.substring(0, 8)}</td>
                <td class="celula-nome">${item.user_name || 'N/A'}</td>
                <td class="celula-email">${item.user_email || 'N/A'}</td>
                <td class="celula-telefone">${item.user_telefone || 'N/A'}</td>
                <td class="celula-scroll">${itensTexto}</td>
                <td class="celula-preco">${totalFormatado}</td>
                <td class="celula-acoes">
                    <div class="botoes-acoes">
                        <button class="btn-acao" onclick="alterarStatusPedido('${item.id}', '${item.status === 'concluido' ? 'processando' : 'concluido'}')" title="Alterar Status">
                            <i class="fas fa-sync"></i>
                        </button>
                        <button class="btn-acao btn-excluir" onclick="deleteItemDashboard('${item.id}', 'pedido')" title="Excluir Pedido">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </td>
                <td>${dataFormatada}</td>
            `;
        } else if (currentTab === 'reembolsos') {
            const dataFormatada = item.data_criacao 
                ? new Date(item.data_criacao).toLocaleDateString('pt-BR')
                : 'N/A';
            const totalFormatado = typeof item.total === 'number' 
                ? `R$ ${item.total.toFixed(2).replace('.', ',')}`
                : item.total || 'R$ 0,00';
            const itensTexto = Array.isArray(item.itens) && item.itens.length > 0
                ? item.itens.map(i => i.nome || 'Produto').join(', ')
                : 'Nenhum item';
            const statusClass = item.status === 'concluido' ? 'concluido' : '';
            const statusTexto = item.status === 'concluido' ? 'Concluído' : 'Processando';
            const isConcluido = item.status === 'concluido';
            const btnAction = isConcluido 
                ? `<span class="btn-status ${statusClass}" style="cursor: default;">${statusTexto}</span>`
                : `<button class="btn-status ${statusClass}" onclick="atualizarStatusReembolso('${item.id}', 'concluido')">${statusTexto}</button>`;
            
            row.innerHTML = `
                <td class="celula-id">${item.id.substring(0, 8)}</td>
                <td class="celula-nome">${item.cliente_nome || 'N/A'}</td>
                <td class="celula-email">${item.cliente_email || 'N/A'}</td>
                <td class="celula-telefone">${item.cliente_telefone || 'N/A'}</td>
                <td class="celula-id">${item.pedido_id.substring(0, 8)}</td>
                <td class="celula-scroll">${itensTexto}</td>
                <td class="celula-preco">${totalFormatado}</td>
                <td class="celula-acoes">
                    <div class="botoes-acoes">
                        ${btnAction}
                        <button class="btn-acao btn-excluir" onclick="deleteItemDashboard('${item.id}', 'reembolso')" title="Excluir Reembolso">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </td>
                <td>${dataFormatada}</td>
            `;
        }
        
        tableBody.appendChild(row);
    });
}

function formatarTipoUsuario(tipo) {
    const tipos = {
        'cliente': 'Cliente',
        'moderador': 'Moderador', 
        'administrador': 'Administrador'
    };
    return tipos[tipo] || 'Cliente';
}

function updateTableHeaders() {
    const tableHead = document.querySelector('.cabecalho thead tr');
    
    if (currentTab === 'bicicleta') {
        tableHead.innerHTML = `
            <th>ID</th>
            <th>Nome</th>
            <th>Preço</th>
            <th>Categoria</th>
            <th>Descrição</th>
            <th>Ações</th>
        `;
    } else if (currentTab === 'usuarios') {
        tableHead.innerHTML = `
            <th>ID</th>
            <th>Nome</th>
            <th>Email</th>
            <th>Tipo</th>
            <th>Telefone</th>
            <th>Ações</th>
        `;
    } else if (currentTab === 'pedidos') {
        tableHead.innerHTML = `
            <th>ID Pedido</th>
            <th>Cliente</th>
            <th>Email</th>
            <th>Telefone</th>
            <th>Itens</th>
            <th>Total</th>
            <th>Status</th>
            <th>Data</th>
        `;
    } else if (currentTab === 'reembolsos') {
        tableHead.innerHTML = `
            <th>ID Reembolso</th>
            <th>Cliente</th>
            <th>Email</th>
            <th>Telefone</th>
            <th>ID Pedido</th>
            <th>Itens</th>
            <th>Total</th>
            <th>Status</th>
            <th>Data</th>
        `;
    }
}

function updatePagination() {
    let data = [];
    if (currentTab === 'bicicleta') {
        data = bicicletaData;
    } else if (currentTab === 'usuarios') {
        data = userData;
    } else if (currentTab === 'pedidos') {
        data = pedidosData;
    } else if (currentTab === 'reembolsos') {
        data = reembolsosData;
    }
    
    const maxPages = Math.ceil(data.length / rowsPerPage);
    const pagInfo = document.getElementById('page-info');
    
    if (pagInfo) pagInfo.textContent = `Página ${currentPage} de ${maxPages}`;
    
    // Botões de paginação simples
    document.getElementById('first-pag').disabled = currentPage === 1;
    document.getElementById('prev-pag').disabled = currentPage === 1;
    document.getElementById('next-pag').disabled = currentPage === maxPages;
    document.getElementById('last-pag').disabled = currentPage === maxPages;
}

function goToPage(page) {
    const maxPages = getMaxPages();
    if (page >= 1 && page <= maxPages) {
        currentPage = page;
        renderTable();
        updatePagination();
    }
}

function getMaxPages() {
    let data = [];
    if (currentTab === 'bicicleta') {
        data = bicicletaData;
    } else if (currentTab === 'usuarios') {
        data = userData;
    } else if (currentTab === 'pedidos') {
        data = pedidosData;
    } else if (currentTab === 'reembolsos') {
        data = reembolsosData;
    }
    return Math.ceil(data.length / rowsPerPage);
}

function openEditModal(id, type) {
    currentModalId = id;
    currentModalType = type;
    
    const data = currentTab === 'bicicleta' ? bicicletaData : userData;
    const item = data.find(item => item.id === id);
    
    if (!item) return;
    
    if (type === 'bicicleta') {
        document.querySelector('#edit-guia h3').textContent = 'Editar Bicicleta';
        
        document.getElementById('bicicleta-fields').style.display = 'block';
        document.getElementById('user-fields').style.display = 'none';
        
        document.getElementById('edit-nome').value = item.nome || '';
        document.getElementById('edit-preco').value = item.preco || '';
        document.getElementById('edit-descricao').value = item.descricao || '';
        document.getElementById('edit-categoria').value = item.categoria || 'MTB';
        document.getElementById('edit-imagem').value = item.imagem || '';
        document.getElementById('edit-status').value = item.status || 'atualizado';
        
    } else {
        document.querySelector('#edit-guia h3').textContent = 'Editar Usuário';
        
        document.getElementById('bicicleta-fields').style.display = 'none';
        document.getElementById('user-fields').style.display = 'block';
        
        document.getElementById('edit-user-nome').value = item.nome || '';
        document.getElementById('edit-user-email').value = item.email || '';
        document.getElementById('edit-user-senha').value = '';
        document.getElementById('edit-user-telefone').value = item.telefone || '';
        document.getElementById('edit-user-tipo').value = item.tipo || 'cliente';
        
        // Campos de endereço
        document.getElementById('edit-user-cep').value = item.cep || '';
        document.getElementById('edit-user-rua').value = item.rua || '';
        document.getElementById('edit-user-numero').value = item.numero || '';
        document.getElementById('edit-user-complemento').value = item.complemento || '';
        document.getElementById('edit-user-bairro').value = item.bairro || '';
        document.getElementById('edit-user-cidade').value = item.cidade || '';
        document.getElementById('edit-user-estado').value = item.estado || '';
        
        // Aplicar máscara de telefone
        setTimeout(() => {
            if (typeof initPhoneMask === 'function') {
                initPhoneMask('edit-user-telefone');
            }
        }, 100);
    }
    
    document.getElementById('edit-guia').style.display = 'block';
}


function fecharModal() {
    console.log('Fechando modal...'); // Para debug
    document.getElementById('edit-guia').style.display = 'none';
    currentModalId = null;
    currentModalType = null;
}

function validarSenha(senha) {
    if (!senha) return true; // Senha vazia é válida para updates
    const temMaiuscula = /[A-Z]/.test(senha);
    const temNumero = /[0-9]/.test(senha);
    const temCaractereEspecial = /[!@#$%^&*(),.?":{}|<>]/.test(senha);
    const temMinimo = senha.length >= 8;
    
    return temMaiuscula && temNumero && temCaractereEspecial && temMinimo;
}   

async function salvarUserModal() {
    const nome = document.getElementById('edit-user-nome').value;
    const email = document.getElementById('edit-user-email').value;
    const senha = document.getElementById('edit-user-senha').value;
    const telefone = document.getElementById('edit-user-telefone').value;
    const tipo = document.getElementById('edit-user-tipo').value;
    
    // Campos de endereço
    const cep = document.getElementById('edit-user-cep').value;
    const rua = document.getElementById('edit-user-rua').value;
    const numero = document.getElementById('edit-user-numero').value;
    const complemento = document.getElementById('edit-user-complemento').value;
    const bairro = document.getElementById('edit-user-bairro').value;
    const cidade = document.getElementById('edit-user-cidade').value;
    const estado = document.getElementById('edit-user-estado').value;
    
    if (!nome || !email) {
        alert('Nome e email são obrigatórios!');
        return;
    }
    
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(email)) {
        alert('Email inválido!');
        return;
    }
        
    if (senha && !validarSenha(senha)) {
        alert('A senha deve ter pelo menos 8 caracteres, 1 letra maiúscula, 1 número e 1 caractere especial!');
        return;
    }
    
    try {
        const formData = new FormData();
        formData.append('tipo_item', 'usuario');
        formData.append('nome', nome);
        formData.append('email', email);
        if (senha) formData.append('senha', senha);
        formData.append('telefone', telefone);
        formData.append('tipo', tipo);
        
        // Campos de endereço
        formData.append('cep', cep);
        formData.append('rua', rua);
        formData.append('numero', numero);
        formData.append('complemento', complemento);
        formData.append('bairro', bairro);
        formData.append('cidade', cidade);
        formData.append('estado', estado);
        
        const url = currentModalId ? `crud/update.php?id=${currentModalId}` : 'crud/create.php';
        const method = currentModalId ? 'POST' : 'POST';
        
        const response = await fetch(url, {
            method: method,
            body: formData
        });
        
        if (response.ok) {
            const result = await response.json();
            if (result.sucesso) {
                console.log(currentModalId ? 'Usuário atualizado' : 'Usuário criado');
                
                // Recarregar dados do Firebase após atualização
                await loadUserDataFromFirebase();
                
                renderTable();
                updatePagination();
                fecharModal(); // CORREÇÃO: Esta linha deve fechar o modal
                
            } else {
                alert('Erro: ' + result.mensagem);
            }
        } else {
            alert('Erro na requisição');
        }
    } catch (error) {
        console.error('Erro ao salvar usuário:', error);
        alert('Erro ao salvar usuário. Tente novamente.');
    }
}

async function deleteItem(id, type) {
    if (!confirm('Tem certeza que deseja excluir este item permanentemente?')) {
        return;
    }

    try {
        const itemType = type === 'user' ? 'user' : 'bike';
        
        const response = await fetch(`crud/delete.php?id=${encodeURIComponent(id)}&tipo=${itemType}`, {
            method: 'GET'
        });
        
        if (response.ok) {
            const result = await response.json();
            
            if (result.sucesso) {
                // Remove dos dados locais
                if (itemType === 'bike') {
                    bicicletaData = bicicletaData.filter(item => item.id !== id);
                } else {
                    userData = userData.filter(item => item.id !== id);
                }
                
                // Ajusta paginação se necessário
                const currentData = itemType === 'bike' ? bicicletaData : userData;
                const maxPages = Math.ceil(currentData.length / rowsPerPage);
                
                if (currentPage > maxPages && maxPages > 0) {
                    currentPage = maxPages;
                }
                
                renderTable();
                updatePagination();
                
            } else {
                alert('Erro ao excluir: ' + result.erro);
            }
        } else {
            alert('Erro na requisição');
        }
    } catch (error) {
        console.error('Erro ao excluir item:', error);
        alert('Erro ao excluir item');
    }
}

function abrirModalCriacao() {
    currentModalId = null;
    
    document.querySelector('#edit-guia h3').textContent = 
        currentTab === 'bicicleta' ? 'Criar Bicicleta' : 'Criar Usuário';
    
    if (currentTab === 'bicicleta') {
        document.getElementById('bicicleta-fields').style.display = 'block';
        document.getElementById('user-fields').style.display = 'none';
        
        // Limpar campos da bicicleta
        document.getElementById('edit-nome').value = '';
        document.getElementById('edit-preco').value = '';
        document.getElementById('edit-descricao').value = '';
        document.getElementById('edit-categoria').value = 'MTB';
        document.getElementById('edit-imagem').value = '';
        document.getElementById('edit-status').value = 'atualizado';
    } else {
        document.getElementById('bicicleta-fields').style.display = 'none';
        document.getElementById('user-fields').style.display = 'block';
        
        // Limpar campos do usuário
        document.getElementById('edit-user-nome').value = '';
        document.getElementById('edit-user-email').value = '';
        document.getElementById('edit-user-senha').value = '';
        document.getElementById('edit-user-telefone').value = '';
        document.getElementById('edit-user-tipo').value = 'cliente';
        
        // Limpar campos de endereço
        document.getElementById('edit-user-cep').value = '';
        document.getElementById('edit-user-rua').value = '';
        document.getElementById('edit-user-numero').value = '';
        document.getElementById('edit-user-complemento').value = '';
        document.getElementById('edit-user-bairro').value = '';
        document.getElementById('edit-user-cidade').value = '';
        document.getElementById('edit-user-estado').value = '';
        
        // Aplicar máscara de telefone
        setTimeout(() => {
            if (typeof initPhoneMask === 'function') {
                initPhoneMask('edit-user-telefone');
            }
        }, 100);
    }
    
    document.getElementById('edit-guia').style.display = 'block';
}

async function salvarBicicletaModal() {
    const nome = document.getElementById('edit-nome').value;
    const preco = document.getElementById('edit-preco').value;
    const descricao = document.getElementById('edit-descricao').value;
    const categoria = document.getElementById('edit-categoria').value;
    const imagem = document.getElementById('edit-imagem').value;
    const status = document.getElementById('edit-status').value;
    
    if (!nome || !preco || !descricao) {
        alert('Nome, preço e descrição são obrigatórios!');
        return;
    }
    
    try {
        const formData = new FormData();
        formData.append('tipo_item', 'bicicleta');
        formData.append('nome', nome);
        formData.append('preco', preco);
        formData.append('descricao', descricao);
        formData.append('categoria', categoria);
        formData.append('imagem', imagem);
        formData.append('status', status);
        
        const url = currentModalId ? `update.php?id=${currentModalId}` : 'create.php';
        const method = 'POST';
        
        const response = await fetch(url, {
            method: method,
            body: formData
        });
        
        if (response.ok) {
            const result = await response.json();
            if (result.sucesso) {
                console.log(currentModalId ? 'Bicicleta atualizada' : 'Bicicleta criada');
                
                // Atualiza dados locais
                if (currentModalId) {
                    const itemIndex = bicicletaData.findIndex(item => item.id === currentModalId);
                    if (itemIndex !== -1) {
                        bicicletaData[itemIndex] = { ...bicicletaData[itemIndex], nome, preco, descricao, categoria, imagem, status };
                    }
                } else {
                    bicicletaData.push({
                        id: result.id || Date.now().toString(),
                        nome, preco, descricao, categoria, imagem, status
                    });
                }
                
                renderTable();
                updatePagination();
                fecharModal(); 
                
            } else {
                alert('Erro: ' + result.mensagem);
            }
        } else {
            alert('Erro na requisição');
        }
    } catch (error) {
        console.error('Erro ao salvar bicicleta:', error);
        alert('Erro ao salvar bicicleta. Tente novamente.');
    }
}

// Funções para carregar dados do Firebase (mantidas originais)
async function loadFirebaseData() {
    try {
        await loadUserDataFromFirebase();
        bicicletaData = [];
        renderTable();
        updatePagination();
    } catch (error) {
        console.error('Erro ao carregar dados do Firebase:', error);
    }
}

async function loadUserDataFromFirebase() {
    try {
        const formData = new FormData();
        formData.append('action', 'get_users');
        
        const response = await fetch('login.php', {
            method: 'POST',
            body: formData
        });
        
        if (response.ok) {
            const result = await response.json();
            if (result.sucesso) {
                userData = result.usuarios || [];
            } else {
                console.error('Erro ao carregar usuários:', result.mensagem);
                userData = [];
            }
        } else {
            console.error('Erro ao carregar usuários do Firebase');
            userData = [];
        }
        
        renderTable();
        updatePagination();
    } catch (error) {
        console.error('Erro ao carregar dados dos usuários:', error);
        userData = [];
    }
}

async function loadPedidosFromFirebase() {
    try {
        const response = await fetch('crud/read.php?tipo=pedidos');
        const result = await response.json();
        
        if (result.sucesso) {
            pedidosData = result.pedidos || [];
        } else {
            console.error('Erro ao carregar pedidos:', result.mensagem);
            pedidosData = [];
        }
        
        renderTable();
        updatePagination();
    } catch (error) {
        console.error('Erro ao carregar pedidos:', error);
        pedidosData = [];
    }
}

async function loadReembolsosFromFirebase() {
    try {
        const response = await fetch('crud/read.php?tipo=reembolsos');
        const result = await response.json();
        
        if (result.sucesso) {
            reembolsosData = result.reembolsos || [];
        } else {
            console.error('Erro ao carregar reembolsos:', result.mensagem);
            reembolsosData = [];
        }
        
        renderTable();
        updatePagination();
    } catch (error) {
        console.error('Erro ao carregar reembolsos:', error);
        reembolsosData = [];
    }
}

async function atualizarStatusReembolso(id, novoStatus) {
    if (!confirm(`Tem certeza que deseja alterar o status para "${novoStatus === 'concluido' ? 'Concluído' : 'Processando'}"?`)) {
        return;
    }
    
    try {
        const formData = new FormData();
        formData.append('tipo_item', 'reembolso');
        formData.append('status', novoStatus);
        
        const response = await fetch(`crud/update.php?id=${id}`, {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.sucesso) {
            alert('Status atualizado com sucesso!');
            await loadReembolsosFromFirebase();
        } else {
            alert('Erro ao atualizar status: ' + result.mensagem);
        }
    } catch (error) {
        console.error('Erro ao atualizar status:', error);
        alert('Erro ao atualizar status. Tente novamente.');
    }
}

async function alterarStatusPedido(id, novoStatus) {
    try {
        const formData = new FormData();
        formData.append('tipo_item', 'pedido');
        formData.append('status', novoStatus);
        
        const response = await fetch(`crud/update.php?id=${id}`, {
            method: 'POST',
            body: formData
        });
        const result = await response.json();
        if (result.sucesso) {
            await loadPedidosFromFirebase();
        } else {
            alert('Erro ao atualizar status do pedido: ' + result.mensagem);
        }
    } catch (e) {
        console.error('Erro ao atualizar pedido', e);
        alert('Erro ao atualizar pedido.');
    }
}

async function deleteItemDashboard(id, tipo) {
    if (!confirm('Tem certeza que deseja excluir?')) return;
    try {
        const response = await fetch(`crud/delete.php?id=${encodeURIComponent(id)}&tipo=${encodeURIComponent(tipo)}`);
        const result = await response.json();
        if (result.sucesso) {
            if (tipo === 'pedido') await loadPedidosFromFirebase();
            else if (tipo === 'reembolso') await loadReembolsosFromFirebase();
        } else {
            alert('Erro ao excluir: ' + (result.erro || result.mensagem));
        }
    } catch (e) {
        console.error('Erro ao excluir', e);
        alert('Erro ao excluir.');
    }
}