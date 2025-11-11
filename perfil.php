<?php
session_start();
// Verifica se é admin ou moderador
$isPrivileged = isset($_SESSION['role']) && in_array($_SESSION['role'], ['administrador','moderador']);
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Carbone | Perfil</title>
    <link rel="stylesheet" href="css/perfil.css">
    <link rel="shortcut icon" href="imgs/favicon.ico" type="image/x-icon">
</head>

<body>

    <header id="header">
        <div class="container">
            <div class="left">
                <a href="index2.php" class="voltar-btn">
                    <svg height="16" width="16" xmlns="http://www.w3.org/2000/svg" version="1.1" viewBox="0 0 1024 1024">
                        <path d="M874.690416 495.52477c0 11.2973-9.168824 20.466124-20.466124 20.466124l-604.773963 0 188.083679 188.083679c7.992021 7.992021 7.992021 20.947078 0 28.939099-4.001127 3.990894-9.240455 5.996574-14.46955 5.996574-5.239328 0-10.478655-1.995447-14.479783-5.996574l-223.00912-223.00912c-3.837398-3.837398-5.996574-9.046027-5.996574-14.46955 0-5.433756 2.159176-10.632151 5.996574-14.46955l223.019353-223.029586c7.992021-7.992021 20.957311-7.992021 28.949332 0 7.992021 8.002254 7.992021 20.957311 0 28.949332l-188.073446 188.073446 604.753497 0C865.521592 475.058646 874.690416 484.217237 874.690416 495.52477z"></path>
                    </svg>
                    <span>Voltar</span>
                </a>
            </div>
            
            <div class="logo">
                <a href="index2.php">
                    <img src="imgs/spinner.svg" alt="Logo">
                </a>
            </div>
            
            <div class="right-content">
                <?php if ($isPrivileged): ?>
                    <a href="dashboard.php" class="dashboard-btn" target="_blank">Dashboard</a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <main class="profile-container">
        <div class="profile-card">
            <h2>Dados Pessoais</h2>
            
            <form id="profile-form">
                <div class="form-group">
                    <label for="nome">Nome</label>
                    <input type="text" id="nome" name="nome" placeholder="Digite seu nome">
                </div>

                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" placeholder="Digite seu email">
                </div>

                <div class="form-group">
                    <label for="telefone">Telefone</label>
                    <input type="tel" id="telefone" name="telefone" placeholder="(00) 00000-0000">
                </div>

                <div class="form-group">
                    <label for="senha">Password</label>
                    <input type="password" id="senha" name="senha" placeholder="Digite sua senha">
                </div>

                <button type="button" class="atualizar-btn" onclick="atualizarPerfil()">Atualizar Dados</button>
            </form>
        </div>

        <div class="divider-section">
            <div class="divider-line"></div>
        </div>

        <div class="profile-card">
            <h2>Endereço</h2>
            
            <form id="address-form">
                <div class="form-group">
                    <label for="cep">CEP</label>
                    <input type="text" id="cep" name="cep" placeholder="00000-000">
                </div>

                <div class="form-group">
                    <label for="rua">Rua</label>
                    <input type="text" id="rua" name="rua" placeholder="Nome da rua">
                </div>

                <div class="form-group">
                    <label for="numero">Número</label>
                    <input type="text" id="numero" name="numero" placeholder="123">
                </div>

                <div class="form-group">
                    <label for="complemento">Complemento</label>
                    <input type="text" id="complemento" name="complemento" placeholder="Apartamento, casa, etc.">
                </div>

                <div class="form-group">
                    <label for="bairro">Bairro</label>
                    <input type="text" id="bairro" name="bairro" placeholder="Nome do bairro">
                </div>

                <div class="form-group">
                    <label for="cidade">Cidade</label>
                    <input type="text" id="cidade" name="cidade" placeholder="Nome da cidade">
                </div>

                <div class="form-group">
                    <label for="estado">Estado</label>
                    <select id="estado" name="estado">
                        <option value="">Selecione o estado</option>
                        <option value="AC">Acre</option>
                        <option value="AL">Alagoas</option>
                        <option value="AP">Amapá</option>
                        <option value="AM">Amazonas</option>
                        <option value="BA">Bahia</option>
                        <option value="CE">Ceará</option>
                        <option value="DF">Distrito Federal</option>
                        <option value="ES">Espírito Santo</option>
                        <option value="GO">Goiás</option>
                        <option value="MA">Maranhão</option>
                        <option value="MT">Mato Grosso</option>
                        <option value="MS">Mato Grosso do Sul</option>
                        <option value="MG">Minas Gerais</option>
                        <option value="PA">Pará</option>
                        <option value="PB">Paraíba</option>
                        <option value="PR">Paraná</option>
                        <option value="PE">Pernambuco</option>
                        <option value="PI">Piauí</option>
                        <option value="RJ">Rio de Janeiro</option>
                        <option value="RN">Rio Grande do Norte</option>
                        <option value="RS">Rio Grande do Sul</option>
                        <option value="RO">Rondônia</option>
                        <option value="RR">Roraima</option>
                        <option value="SC">Santa Catarina</option>
                        <option value="SP">São Paulo</option>
                        <option value="SE">Sergipe</option>
                        <option value="TO">Tocantins</option>
                    </select>
                </div>

                <button type="button" class="atualizar-btn" onclick="atualizarEndereco()">Atualizar Endereço</button>
            </form>
        </div>

        <div class="divider-section">
            <div class="divider-line"></div>
        </div>

        <button class="pedidos-btn" onclick="abrirPedidos()">Meus Pedidos</button>
    </main>

    <button class="logout-btn" onclick="logout()">Sair</button>

    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-links">
                    <a href="#">Privacidade</a>
                    <a href="#">Termos & Condições</a>
                    <a href="#">Termos de Uso</a>
                    <a href="sobre.php">Sobre Nós</a>
                </div>
            
                <div class="copyright">
                    <p>@2025 - Carbone</p>
                </div>
            </div>
        </div>
    </footer>

    <div id="pedidos-modal" class="modal-overlay">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Meus Pedidos</h3>
                <button class="fechar-btn" onclick="fecharPedidos()">&times;</button>
            </div>
            
            <div class="modal-body" id="pedidos-lista">
                <div class="loading">Carregando pedidos...</div>
            </div>
        </div>
    </div>
    
    <script src="js/phoneMask.js"></script>
    <script src="js/escolherbike.js"></script>
    <script src="js/perfil.js"></script>

    <script>
        // Inicializar máscara de telefone
        document.addEventListener('DOMContentLoaded', function() {
            initPhoneMask('telefone');
        });
    </script>

    <script>
        function abrirPedidos() {
            document.getElementById('pedidos-modal').style.display = 'flex';
            carregarPedidos();
        }

        function fecharPedidos() {
            document.getElementById('pedidos-modal').style.display = 'none';
        }

        async function carregarPedidos() {
            const listaPedidos = document.getElementById('pedidos-lista');
            listaPedidos.innerHTML = '<div class="loading">Carregando pedidos...</div>';
            
            try {
                const response = await fetch('crud/read.php?tipo=pedidos_usuario');
                const result = await response.json();
                
                if (result.sucesso && result.pedidos) {
                    const pedidos = result.pedidos;
                    
                    if (pedidos.length === 0) {
                        listaPedidos.innerHTML = '<div class="empty-pedidos"><p>Você ainda não realizou nenhum pedido.</p></div>';
                    } else {
                        listaPedidos.innerHTML = pedidos.map(pedido => {
                            const dataFormatada = pedido.data_criacao 
                                ? new Date(pedido.data_criacao).toLocaleDateString('pt-BR')
                                : 'Data não disponível';
                            
                            const totalFormatado = typeof pedido.total === 'number' 
                                ? `R$ ${pedido.total.toFixed(2).replace('.', ',')}`
                                : pedido.total || 'R$ 0,00';
                            
                            let statusFormatado = '';
                            let statusClass = '';
                            
                            if (pedido.status === 'reembolsado') {
                                statusFormatado = 'Reembolsado';
                                statusClass = 'status-reembolsado';
                            } else if (pedido.status === 'pago') {
                                statusFormatado = 'Pago';
                                statusClass = 'status-entregue';
                            } else if (pedido.status === 'entregue') {
                                statusFormatado = 'Entregue';
                                statusClass = 'status-entregue';
                            } else if (pedido.status === 'processando') {
                                statusFormatado = 'Processando';
                                statusClass = 'status-processando';
                            } else {
                                statusFormatado = pedido.status || 'Desconhecido';
                                statusClass = 'status-processando';
                            }
                            
                            const itens = pedido.carrinho || [];
                            
                            // Desabilitar botão de reembolso se já houver reembolso ou se status for reembolsado
                            const temReembolso = pedido.tem_reembolso || pedido.status === 'reembolsado';
                            const btnReembolsoDisabled = temReembolso ? 'disabled' : '';
                            const btnReembolsoText = temReembolso ? 'Reembolso Solicitado' : 'Solicitar Reembolso';
                            
                            return `
                                <div class="pedido-card">
                                    <div class="pedido-header">
                                        <div class="pedido-info">
                                            <span class="pedido-id">Pedido #${pedido.id.substring(0, 8)}</span>
                                            <span class="pedido-data">${dataFormatada}</span>
                                        </div>
                                        <span class="pedido-status ${statusClass}">${statusFormatado}</span>
                                    </div>
                                    
                                    <div class="pedido-items">
                                        ${itens.length > 0 ? itens.map(item => {
                                            const nome = item.name || item.nome || 'Produto';
                                            const preco = typeof item.price === 'number' 
                                                ? `R$ ${item.price.toFixed(2).replace('.', ',')}`
                                                : item.preco || 'R$ 0,00';
                                            return `
                                                <div class="pedido-item">
                                                    <span class="item-nome">${nome}</span>
                                                    <span class="item-preco">${preco}</span>
                                                </div>
                                            `;
                                        }).join('') : '<div class="pedido-item"><span>Nenhum item encontrado</span></div>'}
                                    </div>
                                    
                                    <div class="pedido-footer">
                                        <span class="pedido-total">Total: ${totalFormatado}</span>
                                        <button class="reembolso-btn" onclick="solicitarReembolso('${pedido.id}')" ${btnReembolsoDisabled}>
                                            ${btnReembolsoText}
                                        </button>
                                    </div>
                                </div>
                            `;
                        }).join('');
                    }
                } else {
                    listaPedidos.innerHTML = '<div class="empty-pedidos"><p>Erro ao carregar pedidos. Tente novamente.</p></div>';
                }
            } catch (error) {
                console.error('Erro ao carregar pedidos:', error);
                listaPedidos.innerHTML = '<div class="empty-pedidos"><p>Erro ao carregar pedidos. Tente novamente.</p></div>';
            }
        }

        async function solicitarReembolso(pedidoId) {
            if (!confirm('Tem certeza que deseja solicitar reembolso para este pedido?')) {
                return;
            }
            
            try {
                const formData = new FormData();
                formData.append('tipo_item', 'reembolso');
                formData.append('pedido_id', pedidoId);
                
                const response = await fetch('crud/create.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.sucesso) {
                    alert('Solicitação de reembolso criada com sucesso! O administrador analisará sua solicitação.');
                    carregarPedidos(); // Recarregar pedidos
                } else {
                    alert('Erro ao solicitar reembolso: ' + result.mensagem);
                }
            } catch (error) {
                console.error('Erro ao solicitar reembolso:', error);
                alert('Erro ao solicitar reembolso. Tente novamente.');
            }
        }

        // Fechar modal ao clicar fora
        document.getElementById('pedidos-modal').addEventListener('click', function(e) {
            if (e.target === this) {
                fecharPedidos();
            }
        });

        // Fechar modal com ESC
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                fecharPedidos();
            }
        });
    </script>

</body>

</html>