let carrinhoEscolherBike = JSON.parse(localStorage.getItem('escolherbike')) || [];

// Adiciona item ao carrinho
function adicionarAoCarrinho(id, nome, preco, descricao, imagem) {
    // Normalizar preço (remove R$, espaços, converte vírgula para ponto)
    const precoNormalizado = (function(p){
        let s = String(p).replace(/\s|R\$/g, '');
        if (s.includes(',') && s.includes('.')) { s = s.replace(/\./g, '').replace(',', '.'); }
        else if (s.includes(',')) { s = s.replace(',', '.'); }
        s = s.replace(/[^0-9.]/g, '');
        const n = parseFloat(s || '0');
        return n.toFixed(2);
    })(preco);

    // Verificar se já existe no carrinho
    const itemExistente = carrinhoEscolherBike.find(item => item.id === id);
    
    if (itemExistente) {
        itemExistente.quantidade += 1;
    } else {
        carrinhoEscolherBike.push({
            id: id,
            nome: nome,
            preco: precoNormalizado,
            descricao: descricao,
            imagem: imagem,
            quantidade: 1
        });
    }
    
    localStorage.setItem('escolherbike', JSON.stringify(carrinhoEscolherBike));
    atualizarContadorCarrinhoEscolherBike();
    mostrarFeedbackAdicao(nome);
}

// Mostra feedback visual ao adicionar item
function mostrarFeedbackAdicao(nome) {
    const feedback = document.createElement('div');
    feedback.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background: #4CAF50;
        color: white;
        padding: 12px 20px;
        border-radius: 6px;
        z-index: 10000;
        font-size: 14px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        animation: slideIn 0.3s ease-out;
    `;
    feedback.textContent = `${nome} adicionado ao carrinho!`;
    
    // Adicionar CSS da animação
    if (!document.getElementById('feedback-styles')) {
        const style = document.createElement('style');
        style.id = 'feedback-styles';
        style.textContent = `
            @keyframes slideIn {
                from { transform: translateX(100%); opacity: 0; }
                to { transform: translateX(0); opacity: 1; }
            }
            @keyframes slideOut {
                from { transform: translateX(0); opacity: 1; }
                to { transform: translateX(100%); opacity: 0; }
            }
        `;
        document.head.appendChild(style);
    }
    
    document.body.appendChild(feedback);
    
    // Remover após 3 segundos
    setTimeout(() => {
        feedback.style.animation = 'slideOut 0.3s ease-in';
        setTimeout(() => {
            if (feedback.parentNode) {
                feedback.parentNode.removeChild(feedback);
            }
        }, 300);
    }, 3000);
}

function carregarCarrinhoEscolherBike() {
    const cartItems = document.getElementById('cart-items');
    
    if (!cartItems) {
        console.log('Elemento cart-items não encontrado nesta página');
        return;
    }
    
    if (carrinhoEscolherBike.length === 0) {
        cartItems.innerHTML = `
            <div class="empty-cart" style="text-align: center; padding: 40px; color: #666;">
                <h3>Seu carrinho está vazio</h3>
                <p>Adicione algumas bicicletas para começar</p>
                <a href="../index2.php" style="display: inline-block; margin-top: 20px; padding: 12px 24px; background: #1a1a1a; color: white; text-decoration: none; border-radius: 6px;">Continuar Comprando</a>
            </div>
        `;
        return;
    }

    cartItems.innerHTML = '';
    let totalItens = 0;

    carrinhoEscolherBike.forEach(item => {
        totalItens += item.quantidade;
        
        // Limpar preço: remover tudo exceto números e ponto
        const precoLimpo = parseFloat(String(item.preco).replace(/[^0-9.]/g, ''));
        const subtotal = precoLimpo * item.quantidade;
        
        const itemElement = document.createElement('div');
        itemElement.className = 'cart-item';
        itemElement.setAttribute('data-id', item.id);
        itemElement.innerHTML = `
            <div class="item-img">
                <img src="${item.imagem}" alt="${item.nome}">
            </div>
            
            <div class="item-details">
                <h3 class="item-nome">${item.nome}</h3>
                <p class="item-descricao">${item.descricao}</p>
            </div>
            
            <div class="item-controls">
                <div class="qtd-control">
                    <button class="qtd-btn" onclick="mudarQuantidadeEscolherBike('${item.id}', -1)">−</button>
                    <span class="qtd">${item.quantidade}</span>
                    <button class="qtd-btn" onclick="mudarQuantidadeEscolherBike('${item.id}', 1)">+</button>
                </div>
                
                <div class="item-preco">R$ ${subtotal.toFixed(2).replace('.', ',')}</div>
                
                <div class="item-buttons">
                    <button class="remove-btn" onclick="removeItemEscolherBike('${item.id}')">REMOVER</button>
                    <button class="buy-btn-item" onclick="irParaEndereco()">COMPRAR</button>
                </div>
            </div>
        `;
        cartItems.appendChild(itemElement);
    });
}

function mudarQuantidadeEscolherBike(id, change) {
    const item = carrinhoEscolherBike.find(item => item.id === id);
    if (item) {
        const newQuantidade = Math.max(1, item.quantidade + change);
        item.quantidade = newQuantidade;
        
        localStorage.setItem('escolherbike', JSON.stringify(carrinhoEscolherBike));
        
        // Recarregar carrinho
        carregarCarrinhoEscolherBike();
        atualizarContadorCarrinhoEscolherBike();
    }
}

function removeItemEscolherBike(id) {
    carrinhoEscolherBike = carrinhoEscolherBike.filter(item => item.id !== id);
    
    localStorage.setItem('escolherbike', JSON.stringify(carrinhoEscolherBike));
    
    // Recarregar carrinho
    carregarCarrinhoEscolherBike();
    atualizarContadorCarrinhoEscolherBike();
}

function calcularTotalEscolherBike() {
    return carrinhoEscolherBike.reduce((total, item) => {
        const precoLimpo = parseFloat(String(item.preco).replace(/[^0-9.]/g, ''));
        return total + (precoLimpo * item.quantidade);
    }, 0);
}

function atualizarContadorCarrinhoEscolherBike() {
    const totalItens = carrinhoEscolherBike.reduce((total, item) => total + item.quantidade, 0);
    const cartCount = document.getElementById('cart-count');
    if (cartCount) {
        cartCount.textContent = totalItens;
        cartCount.style.display = totalItens > 0 ? 'flex' : 'none';
    }
}

function irParaEndereco() {
    if (carrinhoEscolherBike.length === 0) {
        alert('Seu carrinho está vazio!');
        return;
    }
    
    // Redirecionar para a página de endereço
    window.location.href = '/endereco.php';
}

// Inicializar carrinho ao carregar a página
document.addEventListener('DOMContentLoaded', function() {
    atualizarContadorCarrinhoEscolherBike();
    // Só carregar carrinho se estivermos na página do carrinho
    if (document.getElementById('cart-items')) {
        carregarCarrinhoEscolherBike();
    }
});