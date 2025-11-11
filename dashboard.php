<?php
session_start();
// Apenas administradores podem acessar
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'administrador') {
    header('Location: index2.php?erro=sem_permissao');
    exit;
}
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Carbone | Dashboard</title>
    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="shortcut icon" href="imgs/favicon.ico" type="image/x-icon">
</head>

<body>

    <div class="menu-container">
        <!-- Barra lateral -->
        <aside class="sidebar">
            <nav class="sidebar-nav">
                <div class="nav-item active" data-tab="bicicleta">
                    <i class="fas fa-file-text"></i>
                    <span>Bicicleta</span>
                </div>
                <div class="nav-item" data-tab="usuarios">
                    <i class="fas fa-tags"></i>
                    <span>Usuários</span>
                </div>
                <div class="nav-item" data-tab="pedidos">
                    <i class="fas fa-shopping-cart"></i>
                    <span>Pedidos</span>
                </div>
                <div class="nav-item" data-tab="reembolsos">
                    <i class="fas fa-undo"></i>
                    <span>Reembolsos</span>
                </div>
            </nav>
        </aside>

        <main class="main-content">
            <!-- Caminho de navegação -->
            <div class="breadcrumb">
                <span class="breadcrumb-barra" id="breadcrumb-bar">/bicicleta</span>
            </div>

            <!-- Header -->
            <div class="header">
                <h1 class="title-header" id="title-header">Bicicleta</h1>
                <button class="criar-btn" id="criar-btn" style="display: block;">Criar</button>
            </div>

            <!-- Tabela -->
            <div class="table-container">
                <table class="cabecalho">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nome</th>
                            <th>Preço</th>
                            <th>Descrição</th>
                            <th>Status</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody id="table-body">
                    </tbody>
                </table>
            </div>

            <!-- Editar -->
            <div id="edit-guia" class="edit">
                <div class="edit-content">
                    <div class="edit-header">
                        <h3>Editar Item</h3>
                        <button class="fechar-btn" onclick="fecharModal()">&times;</button>
                    </div>

                    <div class="modal">
                        <div class="modal-scroll">
                            <form id="edit-form">
                          <!-- Campos da Bicicleta -->
<div id="bicicleta-fields">
    <div class="form-group">
        <label for="edit-nome">Nome:</label>
        <input type="text" id="edit-nome" name="nome">
    </div>
    <div class="form-group">
        <label for="edit-preco">Preço:</label>
        <input type="text" id="edit-preco" name="preco">
    </div>
    <div class="form-group">
        <label for="edit-descricao">Descrição:</label>
        <textarea id="edit-descricao" name="descricao" rows="3"></textarea>
    </div>
    <div class="form-group">
        <label for="edit-categoria">Categoria:</label>
        <select id="edit-categoria" name="categoria">
            <option value="MTB">MTB</option>
            <option value="Speed">GRAVEL</option>
        </select>
    </div>
    <div class="form-group">
        <label for="edit-imagem">Imagem:</label>
        <input type="text" id="edit-imagem" name="imagem" placeholder="URL da imagem">
    </div>
    <div class="form-group">
        <label for="edit-status">Status:</label>
        <select id="edit-status" name="status">
            <option value="atualizado">Atualizado</option>
            <option value="promo">Promo</option>
            <option value="novo">Novo</option>
        </select>
    </div>
</div>
                            
                            <!-- Campos do Usuário -->
                            <div id="user-fields" style="display: none;">
                                <div class="form-group">
                                    <label for="edit-user-nome">Nome:</label>
                                    <input type="text" id="edit-user-nome" name="nome">
                                </div>
                                <div class="form-group">
                                    <label for="edit-user-email">Email:</label>
                                    <input type="email" id="edit-user-email" name="email">
                                </div>
                                <div class="form-group">
                                    <label for="edit-user-senha">Nova Senha (deixe vazio para manter atual):</label>
                                    <input type="password" id="edit-user-senha" name="senha" placeholder="Digite nova senha ou deixe vazio">
                                </div>
                                <div class="form-group">
                                    <label for="edit-user-telefone">Telefone:</label>
                                    <input type="tel" id="edit-user-telefone" name="telefone" placeholder="(00) 00000-0000">
                                </div>
                                <div class="form-group">
                                    <label for="edit-user-tipo">Tipo:</label>
                                    <select id="edit-user-tipo" name="tipo">
                                        <option value="cliente">Cliente</option>
                                        <option value="moderador">Moderador</option>
                                        <option value="administrador">Administrador</option>
                                    </select>
                                </div>
                                
                                <!-- Campos de Endereço -->
                                <div class="form-section">
                                    <h4>Endereço</h4>
                                    <div class="form-row">
                                        <div class="form-group">
                                            <label for="edit-user-cep">CEP:</label>
                                            <input type="text" id="edit-user-cep" name="cep" placeholder="00000-000">
                                        </div>
                                        <div class="form-group">
                                            <label for="edit-user-rua">Rua:</label>
                                            <input type="text" id="edit-user-rua" name="rua" placeholder="Nome da rua">
                                        </div>
                                    </div>
                                    <div class="form-row">
                                        <div class="form-group">
                                            <label for="edit-user-numero">Número:</label>
                                            <input type="text" id="edit-user-numero" name="numero" placeholder="123">
                                        </div>
                                        <div class="form-group">
                                            <label for="edit-user-complemento">Complemento:</label>
                                            <input type="text" id="edit-user-complemento" name="complemento" placeholder="Apto, casa, etc.">
                                        </div>
                                    </div>
                                    <div class="form-row">
                                        <div class="form-group">
                                            <label for="edit-user-bairro">Bairro:</label>
                                            <input type="text" id="edit-user-bairro" name="bairro" placeholder="Nome do bairro">
                                        </div>
                                        <div class="form-group">
                                            <label for="edit-user-cidade">Cidade:</label>
                                            <input type="text" id="edit-user-cidade" name="cidade" placeholder="Nome da cidade">
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label for="edit-user-estado">Estado:</label>
                                        <select id="edit-user-estado" name="estado">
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
                                </div>
                            </div>
                            
                            <div class="form-acoes">
                                <button type="button" class="cancel-btn" onclick="fecharModal()">Cancelar</button>
                                <button type="submit" class="update-btn">Atualizar</button>
                            </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Paginação -->
            <div class="pag-container">
                <div class="paginacao">
                    <button class="pag-btn" id="first-pag">
                        <i class="fas fa-angle-double-left"></i>
                    </button>
                    <button class="pag-btn" id="prev-pag">
                        <i class="fas fa-angle-left"></i>
                    </button>
                    <button class="pag-btn" id="next-pag">
                        <i class="fas fa-angle-right"></i>
                    </button>
                    <button class="pag-btn" id="last-pag">
                        <i class="fas fa-angle-double-right"></i>
                    </button>
                </div>
                
                <div class="pag-info">
                    <span id="page-info">Página 1 de 201</span>
                </div>

                <div class="pag-rows">
                    <span>Linhas por página</span>
                    <select id="rows-por-pag">
                        <option value="5" selected>5</option>
                        <option value="10">10</option>
                        <option value="20">20</option>
                        <option value="50">50</option>
                    </select>
                </div>
            </div>
        </main>
    </div>

    <script src="js/dashboard.js"></script>
    <script src="js/phoneMask.js"></script>
    <script>
        // Inicializar máscara de telefone no dashboard (também auto-inicializa via phoneMask.js)
        document.addEventListener('DOMContentLoaded', function() {
            initPhoneMask('edit-user-telefone');
        });
    </script>
    
</body>

</html>