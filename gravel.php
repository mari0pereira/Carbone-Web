<?php 
session_start();
// Verifica se é admin ou moderador
$isPrivileged = isset($_SESSION['role']) && in_array($_SESSION['role'], ['administrador','moderador']);

// API endpoint para buscar bicicleta por ID
if (isset($_GET['action']) && $_GET['action'] === 'get_bicicleta' && isset($_GET['id'])) {
    header('Content-Type: application/json');
    require 'firebase.php';
    
    try {
        $bicicletaId = $_GET['id'];
        $bicicletaRef = $database->getReference("bicicletas/$bicicletaId");
        $bicicleta = $bicicletaRef->getValue();
        
        if ($bicicleta) {
            echo json_encode([
                'sucesso' => true,
                'bicicleta' => [
                    'id' => $bicicletaId,
                    'nome' => $bicicleta['nome'] ?? '',
                    'preco' => $bicicleta['preco'] ?? '',
                    'descricao' => $bicicleta['descricao'] ?? '',
                    'categoria' => $bicicleta['categoria'] ?? 'GRAVEL',
                    'imagem' => $bicicleta['imagem'] ?? '',
                    'status' => $bicicleta['status'] ?? 'atualizado',
                    'posicao' => isset($bicicleta['posicao']) ? (int)$bicicleta['posicao'] : null,
                    'cor' => $bicicleta['cor'] ?? [],
                    'tamanho' => $bicicleta['tamanho'] ?? []
                ]
            ]);
        } else {
            echo json_encode([
                'sucesso' => false,
                'mensagem' => 'Bicicleta não encontrada'
            ]);
        }
    } catch (Exception $e) {
        echo json_encode([
            'sucesso' => false,
            'mensagem' => 'Erro ao buscar bicicleta: ' . $e->getMessage()
        ]);
    }
    exit;
}

// Busca todas as bicicletas do Firebase
function buscarBicicletas() {
    require 'firebase.php';
    try {
        $bicicletasRef = $database->getReference('bicicletas');
        $bicicletas = $bicicletasRef->getValue();
        
        if ($bicicletas) {
            $bicicletasArray = [];
            foreach ($bicicletas as $id => $bicicleta) {
                $bicicletasArray[] = [
                    'id' => $id,
                    'nome' => $bicicleta['nome'] ?? '',
                    'preco' => $bicicleta['preco'] ?? '',
                    'descricao' => $bicicleta['descricao'] ?? '',
                    'categoria' => $bicicleta['categoria'] ?? 'GRAVEL',
                    'imagem' => $bicicleta['imagem'] ?? '',
                    'status' => $bicicleta['status'] ?? 'atualizado',
                    'posicao' => isset($bicicleta['posicao']) ? (int)$bicicleta['posicao'] : null,
                    'cor' => $bicicleta['cor'] ?? [],
                    'tamanho' => $bicicleta['tamanho'] ?? []
                ];
            }
            return $bicicletasArray;
        }
        return [];
    } catch (Exception $e) {
        return [];
    }
}

$bicicletas = buscarBicicletas();

// Formata preço no padrão brasileiro
function formatarPrecoBR($valor){
    $num = (float)str_replace([',',' '], ['.',''], (string)$valor);
    return 'R$ ' . number_format($num, 2, ',', '.');
}

// Filtrar apenas Gravels
$gravelBikes = array_values(array_filter($bicicletas, function($bike) { 
    return ($bike['categoria'] ?? 'GRAVEL') === 'GRAVEL'; 
}));

// Ordenar por posição (1, 2, 3...)
usort($gravelBikes, function($a, $b) {
    $posA = isset($a['posicao']) ? (int)$a['posicao'] : 999;
    $posB = isset($b['posicao']) ? (int)$b['posicao'] : 999;
    return $posA - $posB;
});

// Extrair cores únicas (agrupadas por nome, ignora hex/rgb diferentes)
$coresUnicas = [];
foreach ($gravelBikes as $bike) {
    if (isset($bike['cor']) && is_array($bike['cor'])) {
        foreach ($bike['cor'] as $cor) {
            $nomeCor = trim($cor['nome'] ?? '');
            if ($nomeCor && !isset($coresUnicas[$nomeCor])) {
                $coresUnicas[$nomeCor] = [
                    'nome' => $nomeCor,
                    'hex' => $cor['hex'] ?? '#000000',
                    'count' => 0
                ];
            }
            if ($nomeCor) {
                $coresUnicas[$nomeCor]['count']++;
            }
        }
    }
}

// Extrair tamanhos únicos
$tamanhosUnicos = [];
foreach ($gravelBikes as $bike) {
    if (isset($bike['tamanho']) && is_array($bike['tamanho'])) {
        foreach ($bike['tamanho'] as $tamanho) {
            if (!isset($tamanhosUnicos[$tamanho])) {
                $tamanhosUnicos[$tamanho] = 0;
            }
            $tamanhosUnicos[$tamanho]++;
        }
    }
}

// Ordenar tamanhos na ordem correta
$ordemTamanhos = ['PP' => 1, 'P' => 2, 'M' => 3, 'G' => 4, 'GG' => 5, 'GGG' => 6];
uksort($tamanhosUnicos, function($a, $b) use ($ordemTamanhos) {
    $orderA = $ordemTamanhos[$a] ?? 999;
    $orderB = $ordemTamanhos[$b] ?? 999;
    return $orderA - $orderB;
});
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Carbone | Gravel Bikes</title>
    <link rel="stylesheet" href="css/gravel.css">
    <link rel="shortcut icon" href="imgs/favicon.ico" type="image/x-icon">
    </head>

<body>
    <header id="header">
        <div class="container">
            <div class="left">
                <nav>
                    <ul>
                        <li><a href="mtb.php">MTB</a></li>
                        <li><a href="gravel.php" class="active">GRAVEL</a></li>
                    </ul>
                </nav>
            </div>
            <div class="right-content">
            <div class="cart-icon" onclick="window.location.href='stripe_exemplo/escolherbike.php'">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 3h2l.4 2M7 13h10l4-8H5.4m0 0L7 13m0 0l-2.5 5M7 13l2.5 5m6-5v6a2 2 0 01-2 2H9a2 2 0 01-2-2v-6m8 0V9a2 2 0 00-2-2H9a2 2 0 00-2 2v4.01"/>
                </svg>
                <span class="cart-count" id="cart-count">0</span>
            </div>
            <div class="logo">
                <a href="index2.php">
                    <img src="imgs/spinner.svg" alt="Logo">
                </a>
            </div>
            <div class="right-content">
                <?php if(isset($_SESSION['user']) && !empty($_SESSION['user'])): ?>
                    <a href="perfil.php" target="_parent">Perfil</a>
                <?php else: ?>
                    <a href="login.php" target="_parent">Login</a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <main class="main-content">
        <div class="page-container">
            <div class="page-header">
                <h1>Gravel Bikes</h1>
            </div>
            
            <div class="content-wrapper">
                <!-- Sidebar Filtros -->
<aside class="sidebar">
    <div class="filter-section">
        
        <!-- ORDENAR POR -->
        <div class="sort-header">
            <span class="sort-label">Ordenar por</span>
            <div class="sort-dropdown">
                <span id="sort-text">Padrão</span>
                <span class="sort-arrow" onclick="toggleSortDropdown()">▼</span>
                <div class="sort-options" id="sort-options">
                <div onclick="selectSort('posicao')">Padrão</div>
                <div onclick="selectSort('nome')">Nome (A - Z)</div>
                <div onclick="selectSort('nome_desc')">Nome (Z - A)</div>
                <div onclick="selectSort('preco_asc')">Preço (Menor - Maior)</div>
                <div onclick="selectSort('preco_desc')">Preço (Maior - Menor)</div>
                </div>
            </div>
        </div>

        <!-- FILTRO DE COR -->
        <div class="filter-group">
            <h3 class="filter-title">COR</h3>
            <div class="color-filters">
                <?php 
                $coresVisiveis = array_slice($coresUnicas, 0, 5, true);
                foreach ($coresVisiveis as $nomeCor => $corData): 
                ?>
                <label class="color-option">
                    <input type="checkbox" value="<?= htmlspecialchars($nomeCor) ?>" onchange="filterBikes()">
                    <span class="dot" style="background: <?= htmlspecialchars($corData['hex']) ?>; border: 2px solid <?= htmlspecialchars($corData['hex']) ?>;">
                        <svg width="20px" height="20px" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg" class="thb-pagination-svg" preserveAspectRatio="none">
                            <circle cx="10" cy="10" r="9" stroke="var(--color-text, #fff)" stroke-width="1.5px" stroke-linecap="round" stroke-linejoin="round"></circle>
                        </svg>
                    </span>
                    <span><?= htmlspecialchars($nomeCor) ?> (<?= $corData['count'] ?>)</span>
                </label>
                <?php endforeach; ?>
                
                <?php if (count($coresUnicas) > 5): ?>
                <div class="color-filters-hidden" style="display: none;">
                    <?php 
                    $coresOcultas = array_slice($coresUnicas, 5, null, true);
                    foreach ($coresOcultas as $nomeCor => $corData): 
                    ?>
                    <label class="color-option">
                        <input type="checkbox" value="<?= htmlspecialchars($nomeCor) ?>" onchange="filterBikes()">
                        <span class="dot" style="background: <?= htmlspecialchars($corData['hex']) ?>; border: 2px solid <?= htmlspecialchars($corData['hex']) ?>;">
                            <svg width="20px" height="20px" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg" class="thb-pagination-svg" preserveAspectRatio="none">
                                <circle cx="10" cy="10" r="9" stroke="var(--color-text, #fff)" stroke-width="1.5px" stroke-linecap="round" stroke-linejoin="round"></circle>
                            </svg>
                        </span>
                        <span><?= htmlspecialchars($nomeCor) ?> (<?= $corData['count'] ?>)</span>
                    </label>
                    <?php endforeach; ?>
                </div>
                <button class="view-more-btn" onclick="toggleColorFilters(this)">Ver mais</button>
                <?php endif; ?>
            </div>
        </div>

        <!-- FILTRO DE TAMANHO -->
        <div class="filter-group">
            <h3 class="filter-title">TAMANHO</h3>
            <div class="size-filters">
                <?php 
                $tamanhosVisiveis = array_slice($tamanhosUnicos, 0, 4, true);
                foreach ($tamanhosVisiveis as $tamanho => $count): 
                ?>
                <label class="size-option">
                    <input type="checkbox" value="<?= htmlspecialchars($tamanho) ?>" onchange="filterBikes()">
                    <span><?= htmlspecialchars($tamanho) ?> (<?= $count ?>)</span>
                </label>
                <?php endforeach; ?>
                
                <?php if (count($tamanhosUnicos) > 4): ?>
                <div class="size-filters-hidden" style="display: none;">
                    <?php 
                    $tamanhosOcultos = array_slice($tamanhosUnicos, 4, null, true);
                    foreach ($tamanhosOcultos as $tamanho => $count): 
                    ?>
                    <label class="size-option">
                        <input type="checkbox" value="<?= htmlspecialchars($tamanho) ?>" onchange="filterBikes()">
                        <span><?= htmlspecialchars($tamanho) ?> (<?= $count ?>)</span>
                    </label>
                    <?php endforeach; ?>
                </div>
                <button class="view-more-btn" onclick="toggleSizeFilters(this)">Ver mais</button>
                <?php endif; ?>
            </div>
        </div>
    </div>
</aside>

                    <div class="bikes-grid" id="bikes-grid">
                        <?php 
                        $currentPage = 1; // Apenas 1 página
                        $cardsPerPage = 5; // 5 bikes em Gravel
                        $startPosition = 1;
                        $endPosition = 5;
                        
                        // Criar array de bicicletas por posição
                        $bikesByPosition = [];
                        $bikesSemPosicao = [];
                        
                        foreach ($gravelBikes as $bike) {
                            if (isset($bike['posicao']) && $bike['posicao'] !== null) {
                                $bikesByPosition[$bike['posicao']] = $bike;
                            } else {
                                $bikesSemPosicao[] = $bike;
                            }
                        }
                        
                        // Preencher posições vazias com bicicletas sem posição
                        $indexSemPosicao = 0;
                        
                        // Criar cards para esta página
                        for ($pos = $startPosition; $pos <= $endPosition; $pos++): 
                            $bike = $bikesByPosition[$pos] ?? null;
                            
                            // Se não há bike nesta posição, tentar usar uma sem posição
                            if (!$bike && $indexSemPosicao < count($bikesSemPosicao)) {
                                $bike = $bikesSemPosicao[$indexSemPosicao];
                                $indexSemPosicao++;
                            }
                            
                            // Preparar cores e tamanhos para data attributes
                            $coresStr = '';
                            if ($bike && isset($bike['cor']) && is_array($bike['cor'])) {
                                $nomesCores = array_map(function($c) { return trim($c['nome'] ?? ''); }, $bike['cor']);
                                $coresStr = implode(',', array_filter($nomesCores));
                            }
                            $tamanhosStr = '';
                            if ($bike && isset($bike['tamanho']) && is_array($bike['tamanho'])) {
                                $tamanhosStr = implode(',', $bike['tamanho']);
                            }
                        ?>
                            <div class="bike-card" 
                                 data-position="<?= $pos ?>" 
                                 <?= $bike ? 'data-bike-id="' . $bike['id'] . '" data-nome="' . htmlspecialchars($bike['nome']) . '" data-preco="' . (float)preg_replace('/[^0-9.]/', '', $bike['preco'] ?? '0') . '" data-status="' . ($bike['status'] ?? '') . '" data-posicao="' . ($bike['posicao'] ?? '999') . '" data-cores="' . htmlspecialchars($coresStr) . '" data-tamanhos="' . htmlspecialchars($tamanhosStr) . '"' : '' ?>>
                                <div class="bike-img">
                                    <?php if ($bike): ?>
                                        <a href="specs.php?id=<?= $bike['id'] ?>">
                                            <img src="<?= htmlspecialchars($bike['imagem'] ?: 'assets/grizl.png') ?>" alt="<?= htmlspecialchars($bike['nome']) ?>">
                                        </a>
                                        <a href="#" class="buy-button" onclick="event.stopPropagation(); adicionarAoCarrinho('<?= $bike['id'] ?>', '<?= htmlspecialchars(addslashes($bike['nome'])) ?>', '<?= htmlspecialchars(addslashes($bike['preco'])) ?>', '<?= htmlspecialchars(addslashes($bike['descricao'])) ?>', '<?= htmlspecialchars(addslashes($bike['imagem'] ?: 'assets/grizl.png')) ?>'); return false;">+BUY</a>
                                        <?php if ($isPrivileged): ?>
                                        <button class="add-button" onclick="abrirModalEdicao('<?= $bike['id'] ?>')">+</button>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <img src="assets/grizl.png" alt="Adicionar bicicleta Gravel">
                                        <div class="buy-button" style="opacity: 0.5; pointer-events: none;">+BUY</div>
                                        <?php if ($isPrivileged): ?>
                                        <button class="add-button" onclick="abrirModalCriacao()">+</button>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                                <div class="bike-info">
                                    <?php if ($bike): ?>
                                        <a href="specs.php?id=<?= $bike['id'] ?>" style="text-decoration: none; color: inherit;">
                                            <h3><?= htmlspecialchars($bike['nome']) ?></h3>
                                            <p class="preco"><?= htmlspecialchars(formatarPrecoBR($bike['preco'])) ?></p>
                                            <p class="descricao"><?= htmlspecialchars($bike['descricao']) ?></p>
                                        </a>
                                    <?php else: ?>
                                        <h3>Adicione uma Gravel Bike</h3>
                                        <p class="preco">Clique no + para criar</p>
                                        <p class="descricao">Escolha a posição desejada</p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endfor; ?>
                    </div>

                    <!-- Paginação removida (apenas uma página) -->
                </div>
            </div>
        </div>
    </main>


    <!-- Modal -->
    <div id="edit-guia" class="edit">
        <div class="edit-content" style="max-height: 90vh; display: flex; flex-direction: column;">
            <div class="edit-header">
                <h3>Criar Bicicleta</h3>
                <button class="fechar-btn" onclick="fecharModal()">&times;</button>
            </div>

            <div class="modal" style="flex: 1; overflow-y: auto; max-height: calc(90vh - 120px); padding: 20px;">
                <form id="edit-form">
                    <input type="hidden" id="edit-bicicleta-id" name="bicicleta_id">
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
                            <label for="edit-posicao">Posição (1 a 18):</label>
                            <input type="number" id="edit-posicao" name="posicao" min="1" max="18" placeholder="Ex.: 1">
                        </div>
                        <div class="form-group">
                            <label for="edit-descricao">Descrição:</label>
                            <textarea id="edit-descricao" name="descricao" rows="3"></textarea>
                        </div>
                        <div class="form-group">
                            <label for="edit-categoria">Categoria:</label>
                            <select id="edit-categoria" name="categoria">
                                <option value="MTB">MTB</option>
                                <option value="GRAVEL" selected>GRAVEL</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="edit-imagem">Imagem:</label>
                            <input type="text" id="edit-imagem" name="imagem" placeholder="URL da imagem" onchange="previewImage(this.value)">
                            <div id="image-preview" style="margin-top: 8px; text-align: center; display: none;">
                                <img id="preview-img" src="" alt="Preview" style="max-width: 150px; max-height: 100px; border-radius: 6px; border: 1px solid #d1d5db; box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);">
                            </div>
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

                    <div class="form-acoes" style="padding: 16px 20px; background-color: #f8fafc; border-top: 1px solid #e2e8f0; border-radius: 0 0 8px 8px; flex-shrink: 0; margin-top: 0;">
                        <button type="button" class="cancel-btn" onclick="fecharModal()">Cancelar</button>
                        <button type="submit" class="update-btn">Criar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        let currentModalId = null;
        const isPrivileged = <?= $isPrivileged ? 'true' : 'false' ?>;

        document.addEventListener('DOMContentLoaded', function() {
            const editForm = document.getElementById('edit-form');
            if (editForm) {
                editForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    salvarBicicletaModal();
                });
            }

            const editModal = document.getElementById('edit-guia');
            if (editModal) {
                editModal.addEventListener('click', function(e) {
                    if (e.target === this) {
                        fecharModal();
                    }
                });
            }

            document.addEventListener('keydown', function(event) {
                if (event.key === 'Escape') {
                    fecharModal();
                }
            });

            // Search functionality
            const searchInput = document.getElementById('search-input');
            if (searchInput) {
                searchInput.addEventListener('input', function() {
                    filterBikesBySearch(this.value);
                });
            }
        });

        function abrirModalCriacao() {
            abrirModalEdicao(null);
        }

        async function abrirModalEdicao(bicicletaId) {
            currentModalId = bicicletaId;
            
            if (bicicletaId) {
                // Modo edição - carregar dados existentes
                document.querySelector('#edit-guia h3').textContent = 'Editar Bicicleta';
                document.getElementById('edit-bicicleta-id').value = bicicletaId;

                try {
                    // Buscar dados da bicicleta
                    const response = await fetch('gravel.php?action=get_bicicleta&id=' + bicicletaId);
                    const result = await response.json();
                    
                    if (result.sucesso) {
                        const bike = result.bicicleta;
                        document.getElementById('edit-nome').value = bike.nome || '';
                        document.getElementById('edit-preco').value = bike.preco || '';
                        document.getElementById('edit-posicao').value = bike.posicao || '';
                        document.getElementById('edit-descricao').value = bike.descricao || '';
                        document.getElementById('edit-categoria').value = bike.categoria || 'GRAVEL';
                        document.getElementById('edit-imagem').value = bike.imagem || '';
                        document.getElementById('edit-status').value = bike.status || 'atualizado';
                        
                        // Mostrar preview da imagem se existir
                        if (bike.imagem && bike.imagem.trim() !== '') {
                            previewImage(bike.imagem);
                        }
                    } else {
                        alert('Erro ao carregar dados da bicicleta: ' + result.mensagem);
                        return;
                    }
                } catch (error) {
                    console.error('Erro ao carregar bicicleta:', error);
                    alert('Erro ao carregar dados da bicicleta');
                    return;
                }
            } else {
                // Modo criação - campos vazios
                document.querySelector('#edit-guia h3').textContent = 'Criar Bicicleta';
                document.getElementById('edit-bicicleta-id').value = '';

                document.getElementById('edit-nome').value = '';
                document.getElementById('edit-preco').value = '';
                document.getElementById('edit-posicao').value = '';
                document.getElementById('edit-descricao').value = '';
                document.getElementById('edit-categoria').value = 'GRAVEL';
                document.getElementById('edit-imagem').value = '';
                document.getElementById('edit-status').value = 'atualizado';
                
                // Limpar preview da imagem
                document.getElementById('image-preview').style.display = 'none';
            }

            document.getElementById('edit-guia').style.display = 'block';
        }

        function fecharModal() {
            document.getElementById('edit-guia').style.display = 'none';
            currentModalId = null;
            // Limpar preview da imagem
            document.getElementById('image-preview').style.display = 'none';
        }

        function previewImage(url) {
            const preview = document.getElementById('image-preview');
            const img = document.getElementById('preview-img');
            
            if (url && url.trim() !== '') {
                img.src = url;
                img.onload = function() {
                    preview.style.display = 'block';
                };
                img.onerror = function() {
                    preview.style.display = 'none';
                    alert('Erro ao carregar a imagem. Verifique se a URL está correta.');
                };
            } else {
                preview.style.display = 'none';
            }
        }

        async function salvarBicicletaModal() {
            const nome = document.getElementById('edit-nome').value;
            const preco = document.getElementById('edit-preco').value;
            const posicao = document.getElementById('edit-posicao').value;
            const descricao = document.getElementById('edit-descricao').value;
            const categoria = document.getElementById('edit-categoria').value;
            const imagem = document.getElementById('edit-imagem').value;
            const status = document.getElementById('edit-status').value;
            const bicicletaId = document.getElementById('edit-bicicleta-id').value;

            if (!nome || !preco || !descricao) {
                alert('Nome, preço e descrição são obrigatórios!');
                return;
            }

            // Validação de posição para criação (não para edição)
            if (!bicicletaId && posicao) {
                // Verificar se já existe uma bicicleta nesta posição
                const existingCards = document.querySelectorAll('.bike-card[data-bike-id]');
                for (let card of existingCards) {
                    if (card.dataset.posicao === posicao) {
                        alert('Já existe uma bicicleta cadastrada nesta posição! Escolha outra posição ou edite a existente.');
                        return;
                    }
                }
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
                
                // Se tem ID, é edição; se não tem, é criação
                let url, method;
                if (bicicletaId) {
                    // Edição: usar update.php
                    url = `crud/update.php?id=${bicicletaId}`;
                    method = 'POST';
                    if (posicao) formData.append('posicao', posicao);
                } else {
                    // Criação: usar create.php
                    url = 'crud/create.php';
                    method = 'POST';
                    if (posicao) formData.append('posicao', posicao);
                }

                const response = await fetch(url, {
                    method: method,
                    body: formData
                });

                if (response.ok) {
                    const result = await response.json();
                    if (result.sucesso) {
                        const mensagem = bicicletaId ? 'Bicicleta atualizada com sucesso!' : 'Bicicleta criada com sucesso!';
                        alert(mensagem);
                        fecharModal();
                        // Recarregar a página para mostrar as mudanças
                        window.location.reload();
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

// Abre/fecha dropdown de ordenação
function toggleSortDropdown() {
    const options = document.getElementById('sort-options');
    const arrow = document.querySelector('.sort-arrow');
    options.classList.toggle('active');
    arrow.classList.toggle('open');
}

// Seleciona opção de ordenação
function selectSort(sortValue) {
    const sortText = document.getElementById('sort-text');
    const options = document.getElementById('sort-options');
    const arrow = document.querySelector('.sort-arrow');
    
    switch(sortValue) {
        case 'posicao':
            sortText.textContent = 'Padrão';
            break;
        case 'nome':
            sortText.textContent = 'Nome (A - Z)';
            break;
        case 'nome_desc':
            sortText.textContent = 'Nome (Z - A)';
            break;
        case 'preco_asc':
            sortText.textContent = 'Preço (Menor - Maior)';
            break;
        case 'preco_desc':
            sortText.textContent = 'Preço (Maior - Menor)';
            break;
    }
    
    options.classList.remove('active');
    arrow.classList.remove('open');
    sortBikes(sortValue);
}

// Ordena as bicicletas conforme critério selecionado
function sortBikes(sortValue) {
    const grid = document.getElementById('bikes-grid');
    const cards = Array.from(grid.querySelectorAll('.bike-card[data-bike-id]'));
    
    cards.sort((a, b) => {
        switch(sortValue) {
            case 'posicao':
                return parseInt(a.dataset.posicao) - parseInt(b.dataset.posicao);
            case 'nome':
                return a.dataset.nome.localeCompare(b.dataset.nome);
            case 'nome_desc':
                return b.dataset.nome.localeCompare(a.dataset.nome);
            case 'preco_asc':
                return parseFloat(a.dataset.preco) - parseFloat(b.dataset.preco);
            case 'preco_desc':
                return parseFloat(b.dataset.preco) - parseFloat(a.dataset.preco);
            default:
                return 0;
        }
    });
    
    grid.innerHTML = '';
    cards.forEach(card => grid.appendChild(card));
}

// Fecha dropdown ao clicar fora
document.addEventListener('click', function(event) {
    const sortDropdown = document.querySelector('.sort-dropdown');
    const sortOptions = document.getElementById('sort-options');
    const arrow = document.querySelector('.sort-arrow');
    
    if (sortDropdown && !sortDropdown.contains(event.target)) {
        if (sortOptions) {
            sortOptions.classList.remove('active');
        }
        if (arrow) {
            arrow.classList.remove('open');
        }
    }
});

// Mostra/esconde cores adicionais
function toggleColorFilters(btn) {
    const hiddenFilters = document.querySelector('.color-filters-hidden');
    if (hiddenFilters && hiddenFilters.style.display === 'none') {
        hiddenFilters.style.display = 'flex';
        btn.textContent = 'Ver menos';
    } else if (hiddenFilters) {
        hiddenFilters.style.display = 'none';
        btn.textContent = 'Ver mais';
    }
}

// Mostra/esconde tamanhos adicionais
function toggleSizeFilters(btn) {
    const hiddenFilters = document.querySelector('.size-filters-hidden');
    if (hiddenFilters && hiddenFilters.style.display === 'none') {
        hiddenFilters.style.display = 'flex';
        btn.textContent = 'Ver menos';
    } else if (hiddenFilters) {
        hiddenFilters.style.display = 'none';
        btn.textContent = 'Ver mais';
    }
}

// Filtra bicicletas por cor e/ou tamanho selecionados
function filterBikes() {
    const colorCheckboxes = document.querySelectorAll('.color-filters input[type="checkbox"]:checked, .color-filters-hidden input[type="checkbox"]:checked');
    const sizeCheckboxes = document.querySelectorAll('.size-filters input[type="checkbox"]:checked, .size-filters-hidden input[type="checkbox"]:checked');
    
    const selectedColors = Array.from(colorCheckboxes).map(cb => cb.value.toLowerCase().trim());
    const selectedSizes = Array.from(sizeCheckboxes).map(cb => cb.value.toUpperCase().trim());
    
    const cards = document.querySelectorAll('.bike-card[data-bike-id]');
    
    cards.forEach(card => {
        let isVisible = true;
        
        // Verificar se a cor selecionada está na bicicleta
        if (selectedColors.length > 0) {
            const bikeCores = (card.dataset.cores || '').toLowerCase().split(',').map(c => c.trim());
            const hasMatchingColor = selectedColors.some(selectedColor => 
                bikeCores.some(bikeCor => bikeCor.includes(selectedColor) || selectedColor.includes(bikeCor))
            );
            if (!hasMatchingColor) {
                isVisible = false;
            }
        }
        
        // Verificar se o tamanho selecionado está na bicicleta
        if (selectedSizes.length > 0 && isVisible) {
            const bikeTamanhos = (card.dataset.tamanhos || '').toUpperCase().split(',').map(t => t.trim());
            const hasMatchingSize = selectedSizes.some(selectedSize => 
                bikeTamanhos.includes(selectedSize)
            );
            if (!hasMatchingSize) {
                isVisible = false;
            }
        }
        
        card.style.display = isVisible ? 'block' : 'none';
    });
}

        function filterBikesBySearch(searchTerm) {
            const cards = document.querySelectorAll('.bike-card[data-bike-id]');
            
            cards.forEach(card => {
                const bikeName = card.querySelector('h3').textContent.toLowerCase();
                const bikeDescription = card.querySelector('.descricao').textContent.toLowerCase();
                const searchLower = searchTerm.toLowerCase();
                
                if (bikeName.includes(searchLower) || bikeDescription.includes(searchLower)) {
                    card.style.display = 'block';
                } else {
                    card.style.display = searchTerm === '' ? 'block' : 'none';
                }
            });
        }

        function escapeHtml(unsafe) {
            return String(unsafe)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }
    </script>
    <script src="js/escolherbike.js"></script>
</body>

</html>
