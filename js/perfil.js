document.addEventListener('DOMContentLoaded', function() {
    carregarDadosUsuario();
    
    // Botão de atualizar perfil
    const atualizarBtn = document.querySelector('.atualizar-btn');
    if (atualizarBtn) {
        atualizarBtn.addEventListener('click', function() {
            atualizarPerfil();
        });
    }
});

// Carrega dados do usuário logado
async function carregarDadosUsuario() {
    try {
        const response = await fetch('crud/edit.php', {
            method: 'GET',
            headers: {
                'Content-Type': 'application/json',
            }
        });
        
        const data = await response.json();
        
        if (data.sucesso && data.dados) {
            // Preencher formulário de dados pessoais
            document.getElementById('nome').value = data.dados.nome || '';
            document.getElementById('email').value = data.dados.email || '';
            document.getElementById('telefone').value = data.dados.telefone || '';
            
            // Preencher formulário de endereço
            document.getElementById('cep').value = data.dados.cep || '';
            document.getElementById('rua').value = data.dados.rua || '';
            document.getElementById('numero').value = data.dados.numero || '';
            document.getElementById('complemento').value = data.dados.complemento || '';
            document.getElementById('bairro').value = data.dados.bairro || '';
            document.getElementById('cidade').value = data.dados.cidade || '';
            document.getElementById('estado').value = data.dados.estado || '';
            
            document.getElementById('senha').placeholder = 'Deixe em branco para manter a senha atual';
        } else {
            console.error('Erro ao carregar dados:', data.mensagem);
        }
    } catch (error) {
        console.error('Erro na requisição:', error);
    }
}

// Atualiza dados pessoais do perfil
async function atualizarPerfil() {
    const nome = document.getElementById('nome').value.trim();
    const email = document.getElementById('email').value.trim();
    const telefone = document.getElementById('telefone').value.trim();
    const senha = document.getElementById('senha').value;
    
    // Validar campos obrigatórios
    if (!nome || !email || !telefone) {
        mostrarNotificacao('Preencha todos os campos obrigatórios.', 'erro');
        return;
    }
    
    // Validar formato de email
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(email)) {
        mostrarNotificacao('Digite um email válido.', 'erro');
        return;
    }
    
    try {
        const formData = new FormData();
        formData.append('tipo_update', 'perfil');
        formData.append('nome', nome);
        formData.append('email', email);
        formData.append('telefone', telefone);
        formData.append('senha', senha);
        
        const response = await fetch('crud/update.php', {
            method: 'POST',
            body: formData
        });
        
        const data = await response.json();
        
        if (data.sucesso) {
            mostrarNotificacao('Perfil atualizado com sucesso!', 'sucesso');
            // Limpar campo de senha
            document.getElementById('senha').value = '';
            document.getElementById('senha').placeholder = 'Deixe em branco para manter a senha atual';
        } else {
            mostrarNotificacao('Erro ao atualizar perfil: ' + data.mensagem, 'erro');
        }
    } catch (error) {
        console.error('Erro na requisição:', error);
        mostrarNotificacao('Erro ao atualizar perfil.', 'erro');
    }
}

// Atualiza endereço do usuário
async function atualizarEndereco() {
    const cep = document.getElementById('cep').value.trim();
    const rua = document.getElementById('rua').value.trim();
    const numero = document.getElementById('numero').value.trim();
    const complemento = document.getElementById('complemento').value.trim();
    const bairro = document.getElementById('bairro').value.trim();
    const cidade = document.getElementById('cidade').value.trim();
    const estado = document.getElementById('estado').value.trim();
    
    // Validar campos obrigatórios
    if (!cep || !rua || !numero || !bairro || !cidade || !estado) {
        mostrarNotificacao('Preencha todos os campos obrigatórios do endereço.', 'erro');
        return;
    }
    
    try {
        const formData = new FormData();
        formData.append('tipo_update', 'endereco');
        formData.append('cep', cep);
        formData.append('rua', rua);
        formData.append('numero', numero);
        formData.append('complemento', complemento);
        formData.append('bairro', bairro);
        formData.append('cidade', cidade);
        formData.append('estado', estado);
        
        const response = await fetch('crud/update.php', {
            method: 'POST',
            body: formData
        });
        
        const data = await response.json();
        
        if (data.sucesso) {
            mostrarNotificacao('Endereço atualizado com sucesso!', 'sucesso');
        } else {
            mostrarNotificacao('Erro ao atualizar endereço: ' + data.mensagem, 'erro');
        }
    } catch (error) {
        console.error('Erro na requisição:', error);
        mostrarNotificacao('Erro ao atualizar endereço.', 'erro');
    }
}

// Exibe notificação de sucesso ou erro
function mostrarNotificacao(mensagem, tipo) {
    const notifAnterior = document.querySelector('.notificacao');
    if (notifAnterior) {
        notifAnterior.remove();
    }
    
    const notificacao = document.createElement('div');
    notificacao.className = `notificacao notificacao-${tipo}`;
    notificacao.textContent = mensagem;
    
    document.body.appendChild(notificacao);
    
    setTimeout(() => {
        notificacao.classList.add('mostrar');
    }, 10);
    
    // Remove após 3 segundos
    setTimeout(() => {
        notificacao.classList.remove('mostrar');
        setTimeout(() => {
            notificacao.remove();
        }, 300);
    }, 3000);
}

// Faz logout do usuário
function logout() {
    if (confirm('Tem certeza que deseja sair?')) {
        if (typeof limparCarrinho === 'function') {
            limparCarrinho();
        }
        window.location.href = 'crud/logout.php';
    }
}