<?php 
session_start();
$isAdmin = isset($_SESSION['role']) && $_SESSION['role'] === 'administrador';

// ID da bicicleta vindo da URL
$bikeId = $_GET['id'] ?? null;

// Busca dados da bicicleta no Firebase
function getBikeData($bikeId) {
    if (!$bikeId) return null;
    
    require 'firebase.php';
    try {
        $bicicletaRef = $database->getReference("bicicletas/$bikeId");
        $bicicleta = $bicicletaRef->getValue();
        
        if ($bicicleta) {
            // Formatar especificações
            $especificacoesBrutas = $bicicleta['especificacoes'] ?? [];
            $especificacoesFormatadas = [];
            if (is_array($especificacoesBrutas)) {
                $isLista = array_key_exists(0, $especificacoesBrutas);
                if ($isLista) {
                    foreach ($especificacoesBrutas as $spec) {
                        if (isset($spec['id'])) {
                            $especificacoesFormatadas[$spec['id']] = $spec['value'] ?? '';
                        }
                    }
                } else {
                    $especificacoesFormatadas = $especificacoesBrutas;
                }
            }
            
            return [
                'id' => $bikeId,
                'nome' => $bicicleta['nome'] ?? '',
                'preco' => $bicicleta['preco'] ?? '',
                'descricao' => $bicicleta['descricao'] ?? '',
                'categoria' => $bicicleta['categoria'] ?? 'MTB',
                'imagem' => $bicicleta['imagem'] ?? '',
                'status' => $bicicleta['status'] ?? 'atualizado',
                'cor' => $bicicleta['cor'] ?? [],
                'tamanho' => $bicicleta['tamanho'] ?? [],
                'especificacoes' => $especificacoesFormatadas,
                'geometria_imagem' => $bicicleta['geometria_imagem'] ?? '',
                'maisImagens' => $bicicleta['maisImagens'] ?? []
            ];
        }
        return null;
    } catch (Exception $e) {
        return null;
    }
}

// API endpoint para buscar dados da bicicleta
if (isset($_GET['action']) && $_GET['action'] === 'get_specs' && isset($_GET['id'])) {
    header('Content-Type: application/json');
    $bikeData = getBikeData($_GET['id']);
    if ($bikeData) {
        echo json_encode(['sucesso' => true, 'bike' => $bikeData]);
    } else {
        echo json_encode(['sucesso' => false, 'mensagem' => 'Bicicleta não encontrada']);
    }
    exit;
}

$bike = getBikeData($bikeId);
$isMTB = ($bike['categoria'] ?? 'MTB') === 'MTB';

function formatarPrecoBR($valor){
    $num = (float)str_replace([',',' '], ['.',''], (string)$valor);
    return 'R$ ' . number_format($num, 2, ',', '.');
}
?>
<!doctype html>
<html lang="pt-BR">
  
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Especificações<?= $bike ? ' | ' . htmlspecialchars($bike['nome']) : '' ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Karla:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/specs.css" />
    <link rel="shortcut icon" href="imgs/favicon.ico" type="image/x-icon">
  </head>

  <body>
      
    <header id="header">
        <div class="container">
            <div class="left">
                <nav>
                    <ul>
                        <li><a href="mtb.php" class="<?= $isMTB ? 'active' : '' ?>">MTB</a></li>
                        <li><a href="gravel.php" class="<?= !$isMTB ? 'active' : '' ?>">GRAVEL</a></li>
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

    <section class="hero">
      <div class="hero-container">
        <nav class="breadcrumb">
          <a href="#" class="breadcrumb-link"><?= $isMTB ? 'MOUNTAIN' : 'GRAVEL' ?></a>
          <span class="breadcrumb-separator">/</span>
          <a href="#" class="breadcrumb-link breadcrumb-active"><?= strtoupper(htmlspecialchars($bike['nome'] ?? '')) ?></a>
        </nav>

        <div class="hero-content">
          <div class="hero-image-section">
            <div class="image-container">
              <img
                src="<?= htmlspecialchars($bike['imagem'] ?? 'https://images.unsplash.com/photo-1576435728678-68d0fbf94e91?w=1200&h=800&fit=crop') ?>"
                alt="<?= htmlspecialchars($bike['nome'] ?? 'Bicicleta') ?>"
                class="bike-image"
                id="bikeImage"
              />
              
              <?php if ($isAdmin): ?>
              <button class="add-button" onclick="abrirModalSpecs('<?= $bikeId ?>')" title="Editar Especificações">+</button>
              <?php endif; ?>

              <button class="nav-arrow nav-arrow-left" id="prevBtn">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="m15 18-6-6 6-6"></path>
                </svg>
              </button>

              <button class="nav-arrow nav-arrow-right" id="nextBtn">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="m9 18 6-6-6-6"></path>
                </svg>
              </button>
            </div>

            <div class="image-dots" id="imageDots"></div>
            
            <script>
              window.bikeMainImage = '<?= htmlspecialchars($bike['imagem'] ?? '') ?>';
              window.bikeMaisImagens = <?= json_encode($bike['maisImagens'] ?? []) ?>;
            </script>
          </div>

          <div class="hero-info">
            <div class="product-info">
              <div class="product-header">
                <h1 class="product-title"><?= htmlspecialchars($bike['nome'] ?? 'Bicicleta') ?></h1>
                <p class="product-price"><?= htmlspecialchars(isset($bike['preco']) ? formatarPrecoBR($bike['preco']) : 'R$ 0,00') ?></p>
              </div>

              <div class="color-selector">
                <?php if (!empty($bike['cor'])): ?>
                  <?php foreach ($bike['cor'] as $index => $cor): ?>
                    <div class="color-option">
                      <div class="color-swatch" style="background-color: <?= htmlspecialchars($cor['hex'] ?? '#374151') ?>;"></div>
                      <span class="color-name"><?= htmlspecialchars($cor['nome'] ?? '') ?></span>
                    </div>
                  <?php endforeach; ?>
                <?php else: ?>
                  <p class="size-label">COR</p>
                  <p style="color: #9ca3af;">Nenhuma cor disponível</p>
                <?php endif; ?>
              </div>

              <div class="size-selector">
                <p class="size-label">TAMANHO</p>
                <?php if (!empty($bike['tamanho'])): ?>
                  <div class="size-buttons">
                    <?php foreach ($bike['tamanho'] as $index => $tam): ?>
                      <button class="size-btn <?= $index === 0 ? 'size-btn-active' : '' ?>" data-size="<?= htmlspecialchars($tam) ?>"><?= htmlspecialchars($tam) ?></button>
                    <?php endforeach; ?>
                  </div>
                <?php else: ?>
                  <p style="color: #9ca3af;">Nenhum tamanho disponível</p>
                <?php endif; ?>
              </div>
              <button class="explore" type="button" onclick="adicionarAoCarrinhoESpecs()">COMPRAR</button>
            </div>
          </div>
        </div>
      </div>
    </section>

    <section class="specs">
      <div class="specs-container">
        <h2 class="specs-title">Especificações</h2>

        <div class="specs-layout">
          <div class="specs-column">
            <!-- QUADRO -->
            <div class="specs-category">
              <h3 class="category-title">QUADRO</h3>
              <div class="spec-item">
                <span class="spec-label">Quadro:</span>
                <span class="spec-value" id="spec-display-quadro"><?= htmlspecialchars($bike['especificacoes']['quadro'] ?? 'Não especificado') ?></span>
              </div>
              <div class="spec-item">
                <span class="spec-label"><?= $isMTB ? 'Suspensão Dianteira:' : 'Forqueta:' ?></span>
                <span class="spec-value" id="spec-display-suspensao"><?= htmlspecialchars($bike['especificacoes']['suspensao'] ?? 'Não especificado') ?></span>
              </div>
              <div class="spec-item">
                <span class="spec-label">Caixa de Direção:</span>
                <span class="spec-value" id="spec-display-caixa"><?= htmlspecialchars($bike['especificacoes']['caixa'] ?? 'Não especificado') ?></span>
              </div>
            </div>

            <!-- TRANSMISSÃO -->
            <div class="specs-category">
              <h3 class="category-title">TRANSMISSÃO</h3>
              <div class="spec-item">
                <span class="spec-label">Câmbio Traseiro:</span>
                <span class="spec-value" id="spec-display-cambio"><?= htmlspecialchars($bike['especificacoes']['cambio'] ?? 'Não especificado') ?></span>
              </div>
              <div class="spec-item">
                <span class="spec-label">Corrente:</span>
                <span class="spec-value" id="spec-display-corrente"><?= htmlspecialchars($bike['especificacoes']['corrente'] ?? 'Não especificado') ?></span>
              </div>
              <div class="spec-item">
                <span class="spec-label">Pedivela:</span>
                <span class="spec-value" id="spec-display-pedivela"><?= htmlspecialchars($bike['especificacoes']['pedivela'] ?? 'Não especificado') ?></span>
              </div>
              <div class="spec-item">
                <span class="spec-label">Cassete:</span>
                <span class="spec-value" id="spec-display-cassete"><?= htmlspecialchars($bike['especificacoes']['cassete'] ?? 'Não especificado') ?></span>
              </div>
              
              <?php if ($isMTB): ?>
              <!-- MOVIMENTO CENTRAL (APENAS MTB) -->
              <div class="spec-item">
                <span class="spec-label">Movimento Central:</span>
                <span class="spec-value" id="spec-display-movimento"><?= htmlspecialchars($bike['especificacoes']['movimento'] ?? 'Não especificado') ?></span>
              </div>
              <?php endif; ?>
            </div>
          </div>

          <div class="specs-column">
            <!-- FREIOS -->
            <div class="specs-category">
              <h3 class="category-title">FREIOS</h3>
              <div class="spec-item">
                <span class="spec-label">Freios:</span>
                <span class="spec-value" id="spec-display-freios"><?= htmlspecialchars($bike['especificacoes']['freios'] ?? 'Não especificado') ?></span>
              </div>
            </div>

            <!-- RODAS -->
            <div class="specs-category">
              <h3 class="category-title">RODAS</h3>
              <div class="spec-item">
                <span class="spec-label">Roda Dianteira:</span>
                <span class="spec-value" id="spec-display-roda-dianteira"><?= htmlspecialchars($bike['especificacoes']['roda-dianteira'] ?? 'Não especificado') ?></span>
              </div>
              <div class="spec-item">
                <span class="spec-label">Roda Traseira:</span>
                <span class="spec-value" id="spec-display-roda-traseira"><?= htmlspecialchars($bike['especificacoes']['roda-traseira'] ?? 'Não especificado') ?></span>
              </div>
              <div class="spec-item">
                <span class="spec-label">Pneu:</span>
                <span class="spec-value" id="spec-display-pneu"><?= htmlspecialchars($bike['especificacoes']['pneu'] ?? 'Não especificado') ?></span>
              </div>
            </div>

            <!-- COMPONENTES -->
            <div class="specs-category">
              <h3 class="category-title">COMPONENTES</h3>
              <div class="spec-item">
                <span class="spec-label">Guidão:</span>
                <span class="spec-value" id="spec-display-guidao"><?= htmlspecialchars($bike['especificacoes']['guidao'] ?? 'Não especificado') ?></span>
              </div>
              <div class="spec-item">
                <span class="spec-label">Mesa:</span>
                <span class="spec-value" id="spec-display-mesa"><?= htmlspecialchars($bike['especificacoes']['mesa'] ?? 'Não especificado') ?></span>
              </div>
              <div class="spec-item">
                <span class="spec-label">Selim:</span>
                <span class="spec-value" id="spec-display-selim"><?= htmlspecialchars($bike['especificacoes']['selim'] ?? 'Não especificado') ?></span>
              </div>
              <div class="spec-item">
                <span class="spec-label">Canote de Selim:</span>
                <span class="spec-value" id="spec-display-canote"><?= htmlspecialchars($bike['especificacoes']['canote'] ?? 'Não especificado') ?></span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <section class="geometry">
      <div class="geometry-container">
        <h2 class="geometry-title">Geometria</h2>

        <div class="geometry-content">
          <div class="geometry-image-section">
            <?php if (!empty($bike['geometria_imagem'])): ?>
              <img src="<?= htmlspecialchars($bike['geometria_imagem']) ?>" alt="Geometria <?= htmlspecialchars($bike['nome'] ?? 'Bicicleta') ?>" class="geometry-image" />
            <?php else: ?>
              <p style="color: #9ca3af; text-align: center; padding: 3rem;">Nenhuma imagem de geometria disponível. <?php if ($isAdmin): ?>Use o modal para adicionar.<?php endif; ?></p>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </section>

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

    <!-- Modal de Especificações -->
    <div id="modal-specs" class="edit" style="display: none;">
        <div class="edit-content" style="max-height: 90vh; display: flex; flex-direction: column;">
            <div class="edit-header">
                <h3>Editar Especificações</h3>
                <button class="fechar-btn" onclick="fecharModalSpecs()">&times;</button>
            </div>

            <div class="modal" style="flex: 1; overflow-y: auto; max-height: calc(90vh - 120px); padding: 20px;">
                <form id="specs-form">
                    <input type="hidden" id="specs-bike-id" name="bike_id">
                    <input type="hidden" id="specs-categoria" name="categoria" value="<?= $bike['categoria'] ?? 'MTB' ?>">

                    <!-- Campos fixos somente leitura -->
                    <div class="form-section">
                        <h4>Dados Básicos (somente leitura)</h4>
                        <div class="form-row">
                            <div class="form-group" style="flex:1;">
                                <label for="fixo-nome">Nome</label>
                                <input type="text" id="fixo-nome" readonly>
                            </div>
                            <div class="form-group" style="flex:1;">
                                <label for="fixo-preco">Preço</label>
                                <input type="text" id="fixo-preco" readonly>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group" style="flex:1;">
                                <label for="fixo-categoria">Categoria</label>
                                <input type="text" id="fixo-categoria" readonly>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Cores -->
                    <div class="form-section">
                        <h4>Cores</h4>
                        <div id="cores-container"></div>
                        <button type="button" class="add-item-btn" onclick="adicionarCor()">+ Adicionar Cor</button>
                    </div>

                    <!-- Tamanhos -->
                    <div class="form-section">
                        <h4>Tamanhos</h4>
                        <div id="tamanhos-container"></div>
                        <button type="button" class="add-item-btn" onclick="adicionarTamanho()">+ Adicionar Tamanho</button>
                    </div>

                    <!-- Especificações -->
                    <div class="form-section">
                        <h4>Especificações Técnicas</h4>
                        
                        <!-- QUADRO -->
                        <div class="specs-category-form">
                            <h5>QUADRO</h5>
                            <div class="form-group">
                                <label for="spec-quadro">Quadro:</label>
                                <textarea id="spec-quadro" rows="3" placeholder="Descrição do quadro"></textarea>
                            </div>
                            <div class="form-group">
                                <label for="spec-suspensao"><span id="label-suspensao">Suspensão Dianteira:</span></label>
                                <textarea id="spec-suspensao" rows="3" placeholder="Descrição da suspensão/forqueta"></textarea>
                            </div>
                            <div class="form-group">
                                <label for="spec-caixa">Caixa de Direção:</label>
                                <input type="text" id="spec-caixa" placeholder="Ex: Acros ICR">
                            </div>
                            
                            <!-- Amortecedor Traseiro (APENAS MTB) -->
                            <div class="form-group" id="group-amortecedor" style="display: <?= $isMTB ? 'block' : 'none' ?>;">
                                <label for="spec-amortecedor">Amortecedor Traseiro:</label>
                                <textarea id="spec-amortecedor" rows="3" placeholder="Descrição do amortecedor (apenas MTB)"></textarea>
                            </div>
                        </div>

                        <!-- TRANSMISSÃO -->
                        <div class="specs-category-form">
                            <h5>TRANSMISSÃO</h5>
                            <div class="form-group">
                                <label for="spec-cambio">Câmbio Traseiro:</label>
                                <input type="text" id="spec-cambio" placeholder="Ex: Shimano XT">
                            </div>
                            <div class="form-group">
                                <label for="spec-corrente">Corrente:</label>
                                <input type="text" id="spec-corrente" placeholder="Ex: Shimano Deore, 12 velocidades">
                            </div>
                            <div class="form-group">
                                <label for="spec-pedivela">Pedivela:</label>
                                <input type="text" id="spec-pedivela" placeholder="Ex: Shimano FC-M315-2, 36-22t">
                            </div>
                            <div class="form-group">
                                <label for="spec-cassete">Cassete:</label>
                                <input type="text" id="spec-cassete" placeholder="Ex: Shimano CS-HG400, 11-40T">
                            </div>
                            
                            <!-- Movimento Central (APENAS MTB) -->
                            <div class="form-group" id="group-movimento" style="display: <?= $isMTB ? 'block' : 'none' ?>;">
                                <label for="spec-movimento">Movimento Central:</label>
                                <input type="text" id="spec-movimento" placeholder="Ex: SRAM DUB BSA 73mm (apenas MTB)">
                            </div>
                        </div>

                        <!-- FREIOS -->
                        <div class="specs-category-form">
                            <h5>FREIOS</h5>
                            <div class="form-group">
                                <label for="spec-freios">Freios:</label>
                                <textarea id="spec-freios" rows="2" placeholder="Descrição completa dos freios"></textarea>
                            </div>
                        </div>

                        <!-- RODAS -->
                        <div class="specs-category-form">
                            <h5>RODAS</h5>
                            <div class="form-group">
                                <label for="spec-roda-dianteira">Roda Dianteira:</label>
                                <textarea id="spec-roda-dianteira" rows="2" placeholder="Descrição da roda dianteira"></textarea>
                            </div>
                            <div class="form-group">
                                <label for="spec-roda-traseira">Roda Traseira:</label>
                                <textarea id="spec-roda-traseira" rows="2" placeholder="Descrição da roda traseira"></textarea>
                            </div>
                            <div class="form-group">
                                <label for="spec-pneu">Pneu:</label>
                                <input type="text" id="spec-pneu" placeholder="Ex: Michelin 29x2.25 Force XC">
                            </div>
                        </div>

                        <!-- COMPONENTES -->
                        <div class="specs-category-form">
                            <h5>COMPONENTES</h5>
                            <div class="form-group">
                                <label for="spec-guidao">Guidão:</label>
                                <textarea id="spec-guidao" rows="2" placeholder="Descrição do guidão"></textarea>
                            </div>
                            <div class="form-group">
                                <label for="spec-mesa">Mesa:</label>
                                <input type="text" id="spec-mesa" placeholder="Ex: Sense 60mm, -10°">
                            </div>
                            <div class="form-group">
                                <label for="spec-selim">Selim:</label>
                                <input type="text" id="spec-selim" placeholder="Ex: Selle Royal SRX">
                            </div>
                            <div class="form-group">
                                <label for="spec-canote">Canote de Selim:</label>
                                <input type="text" id="spec-canote" placeholder="Ex: Sense Alumínio 31.6x400mm">
                            </div>
                        </div>
                    </div>

                    <!-- Imagem de Geometria -->
                    <div class="form-section">
                        <h4>Imagem de Geometria</h4>
                        <div class="form-group">
                            <label for="geometria-imagem">URL da Imagem:</label>
                            <input type="url" id="geometria-imagem" name="geometria_imagem" placeholder="https://exemplo.com/geometria.jpg">
                            <div id="geometria-preview" style="margin-top: 8px; text-align: center; display: none;">
                                <img id="geometria-preview-img" src="" alt="Preview" style="max-width: 200px; max-height: 150px; border-radius: 6px;">
                            </div>
                        </div>
                    </div>

                    <!-- Mais Imagens (5 fotos adicionais) -->
                    <div class="form-section">
                        <h4>Mais Imagens (Galeria do Produto)</h4>
                        <p style="color: #6b7280; font-size: 0.875rem; margin-bottom: 12px;">
                            Adicione até 5 fotos adicionais. Total: 1 foto principal (do card) + 5 fotos extras = 6 fotos no carrossel.
                        </p>
                        <div id="mais-imagens-container"></div>
                        <button type="button" class="add-item-btn" onclick="adicionarMaisImagem()" id="btn-add-mais-imagem">+ Adicionar Imagem (0/5)</button>
                    </div>

                    <div class="form-acoes" style="padding: 16px 20px; background-color: #f8fafc; border-top: 1px solid #e2e8f0; border-radius: 0 0 8px 8px; flex-shrink: 0; margin-top: 0;">
                        <button type="button" class="cancel-btn" onclick="fecharModalSpecs()">Cancelar</button>
                        <button type="submit" class="update-btn">Salvar Especificações</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="js/escolherbike.js"></script>
    <script src="js/specs.js"></script>
    
    <script>
        // Detectar categoria
        window.bikeCategoria = '<?= $bike['categoria'] ?? 'MTB' ?>';
        
        document.addEventListener('DOMContentLoaded', function() {
            const isMTB = window.bikeCategoria === 'MTB';
            
            // Atualizar label de suspensão
            const labelSuspensao = document.getElementById('label-suspensao');
            if (labelSuspensao) {
                labelSuspensao.textContent = isMTB ? 'Suspensão Dianteira:' : 'Forqueta:';
            }
            
            // Mostrar/ocultar campos específicos de MTB
            const groupAmortecedor = document.getElementById('group-amortecedor');
            const groupMovimento = document.getElementById('group-movimento');
            
            if (groupAmortecedor) {
                groupAmortecedor.style.display = isMTB ? 'block' : 'none';
            }
            if (groupMovimento) {
                groupMovimento.style.display = isMTB ? 'block' : 'none';
            }
        });
        
        function adicionarAoCarrinhoESpecs() {
            <?php if ($bike): ?>
                const bikeData = {
                    id: '<?= $bike['id'] ?>',
                    nome: '<?= htmlspecialchars($bike['nome']) ?>',
                    preco: '<?= htmlspecialchars($bike['preco']) ?>',
                    descricao: '<?= htmlspecialchars($bike['descricao']) ?>',
                    imagem: '<?= htmlspecialchars($bike['imagem']) ?>'
                };
                
                adicionarAoCarrinho(
                    bikeData.id,
                    bikeData.nome,
                    bikeData.preco,
                    bikeData.descricao,
                    bikeData.imagem
                );
                
                window.location.href = 'stripe_exemplo/escolherbike.php';
            <?php else: ?>
                alert('Erro: Dados da bicicleta não encontrados.');
            <?php endif; ?>
        }
    </script>
    
  </body>

</html>