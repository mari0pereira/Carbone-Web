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
                    'categoria' => $bicicleta['categoria'] ?? 'MTB',
                    'imagem' => $bicicleta['imagem'] ?? '',
                    'status' => $bicicleta['status'] ?? 'atualizado'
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
                    'categoria' => $bicicleta['categoria'] ?? 'MTB',
                    'imagem' => $bicicleta['imagem'] ?? '',
                    'status' => $bicicleta['status'] ?? 'atualizado',
                    'posicao' => isset($bicicleta['posicao']) ? (int)$bicicleta['posicao'] : null,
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

// Filtrar MTBs
$mtbBikesTemp = array_filter($bicicletas, function($bike) { 
    return ($bike['categoria'] ?? 'MTB') === 'MTB'; 
});

// Ordenar por posição (1, 2, 3...)
usort($mtbBikesTemp, function($a, $b) {
    $posA = isset($a['posicao']) ? (int)$a['posicao'] : 999;
    $posB = isset($b['posicao']) ? (int)$b['posicao'] : 999;
    return $posA - $posB;
});

// Mostrar apenas as 2 primeiras (posições 1 e 2)
$mtbBikes = array_slice($mtbBikesTemp, 0, 2);

// Filtrar Gravels
$gravelBikesTemp = array_filter($bicicletas, function($bike) { 
    return ($bike['categoria'] ?? 'GRAVEL') === 'GRAVEL'; 
});

// Ordenar por posição (1, 2, 3...)
usort($gravelBikesTemp, function($a, $b) {
    $posA = isset($a['posicao']) ? (int)$a['posicao'] : 999;
    $posB = isset($b['posicao']) ? (int)$b['posicao'] : 999;
    return $posA - $posB;
});

// Mostrar apenas as 2 primeiras (posições 1 e 2)
$gravelBikes = array_slice($gravelBikesTemp, 0, 2);
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Carbone</title>
    <link rel="stylesheet" href="css/styles.css">
    <link rel="shortcut icon" href="imgs/favicon.ico" type="image/x-icon">
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
</head>

<body>

    <header id="header">
        <div class="container">
            <div class="left">
                <nav>
                    <ul>
                        <li><a href="mtb.php">MTB</a></li>
                        <li><a href="gravel.php">GRAVEL</a></li>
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

    <section class="s-hero">
        <img src="/imgs/scalpel.jpg" alt="Ciclistas na trilha" class="hero-bg" data-aos="zoom-out-left">
        <div class="hero-content">
            <div class="container" data-aos="fade-right"
            data-aos-offset="300"
            data-aos-easing="ease-in-sine">
                <div class="hero-text">
                    <h2>INSTINTO SELVAGEM</h2>
                    <h1>Onde o ar rareia, <br>sua coragem floresce.</h1>
                    <a href="gravel.php">
                    <button class="explore" type="button">EXPLORE</button>
                    </a>
                </div>
            </div>
        </div>
        <ol class="flickity-page-dots">
            <li class="dot is-selected" data-src="imgs/nature.jpg">
                <svg width="20px" height="20px" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg" class="thb-pagination-svg" preserveAspectRatio="none"><circle cx="10" cy="10" r="9" stroke="var(--color-text, #fff)" stroke-width="1.5px" stroke-linecap="round" stroke-linejoin="round"></circle></svg>
            </li>
            <li class="dot" data-src="imgs/lab71.jpg">
                <svg width="20px" height="20px" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg" class="thb-pagination-svg" preserveAspectRatio="none"><circle cx="10" cy="10" r="9" stroke="var(--color-text, #fff)" stroke-width="1.5px" stroke-linecap="round" stroke-linejoin="round"></circle></svg>
            </li>
            <li class="dot" data-src="imgs/fastest.jpg">
                <svg width="20px" height="20px" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg" class="thb-pagination-svg" preserveAspectRatio="none"><circle cx="10" cy="10" r="9" stroke="var(--color-text, #fff)" stroke-width="1.5px" stroke-linecap="round" stroke-linejoin="round"></circle></svg>
            </li>
            <li class="dot" data-src="imgs/bikegotas.jpg">
                <svg width="20px" height="20px" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg" class="thb-pagination-svg" preserveAspectRatio="none"><circle cx="10" cy="10" r="9" stroke="var(--color-text, #fff)" stroke-width="1.5px" stroke-linecap="round" stroke-linejoin="round"></circle></svg>
            </li>
        </ol>
    </section>

    <section class="s-mtb">
        <div class="container">
            <div class="mtb-content">
                <div class="mtb-text">
                    <h2 >Escolha a sua Mountain Bike </h2>
                    <p>Projetada para as montanhas e preparada para tudo.</p>
                    <a href="mtb.php">
                    <button class="explore" type="button">Veja todas as MTB</button>
                    </a>
                </div>
            
<div class="mtb-bikes">
    <?php 
    $cardsExibidos = 0;
    $maxCards = 2;
    
    foreach ($mtbBikes as $bike): 
        if ($cardsExibidos >= $maxCards) break;
    ?>
        <div class="bike-card" onclick="window.location.href='specs.php?id=<?= $bike['id'] ?>'" style="cursor: pointer;">
            <div class="bike-img">
                <img src="<?= htmlspecialchars($bike['imagem'] ?: 'assets/exalt_lt.png') ?>" alt="<?= htmlspecialchars($bike['nome']) ?>">
                
                <a href="#" class="buy-button" onclick="event.stopPropagation(); adicionarAoCarrinho('<?= $bike['id'] ?>', '<?= htmlspecialchars($bike['nome']) ?>', '<?= htmlspecialchars($bike['preco']) ?>', '<?= htmlspecialchars($bike['descricao']) ?>', '<?= htmlspecialchars($bike['imagem'] ?: 'assets/exalt_lt.png') ?>')">+BUY</a>
                <?php if ($isPrivileged): ?>
                <button class="add-button" onclick="event.stopPropagation(); abrirModalEdicao('<?= $bike['id'] ?>')">+</button>
                <?php endif; ?>
            </div>
            <div class="bike-info">
                <h3><?= htmlspecialchars($bike['nome']) ?></h3>
                <p class="preco"><?= htmlspecialchars(formatarPrecoBR($bike['preco'])) ?></p>
                <p class="descricao"><?= htmlspecialchars($bike['descricao']) ?></p>
            </div>
        </div>
    <?php 
        $cardsExibidos++;
    endforeach; 
    ?>
</div>
            </div>
        </div>
    </section>

    
    <section class="s-beneficios">
        <div class="container">
            <div class="beneficios-content">
                <div class="beneficios-img">
                    <img src="imgs/s-hero.jpg" alt="Ciclistas pedalando na estrada">
                </div>
                <div class="beneficios-text">
                    <h2>Reflita sobre si mesmo pedalando em todas as direções.</h2>
                    <p>Ao pedalar, você certamente se sentirá saudável e confortável, pois o ciclismo é um esporte relativamente radical e exige bastante energia para ser gasta.</p>
                    <a href="https://www.momentum-biking.com/global/10-amazing-health-benefits-of-riding-a-pedal-assist-electric-bike?srsltid=AfmBOoq55zmjZQXySYj0x20l3tzPX7jOnh_a6B995UnQAFY9zrhOOIou" class="saber-mais" target="_blank">SABER MAIS</a>
                </div>
            </div>
        </div>
    </section>

    <section class="s-gravel">
    <div class="container">
        <div class="gravel-content">
            <div class="gravel-text">
                <h2>Escolha a sua Gravel Bike</h2>
                <p>Projetada para aventuras e preparada para qualquer terreno.</p>
                <a href="gravel.php">
                    <button class="explore" type="button">Veja todas as Gravel</button>
                    </a>
            </div>
        
        <div class="gravel-bikes">
            <?php 
            // Garantir que sempre temos 2 cards
            $cardsExibidos = 0;
            $maxCards = 2;
            
            // Exibir bicicletas cadastradas
            foreach ($gravelBikes as $bike): 
                if ($cardsExibidos >= $maxCards) break;
            ?>
                <div class="bike-card" onclick="window.location.href='specs.php?id=<?= $bike['id'] ?>'" style="cursor: pointer;">
                    <div class="bike-img">
                        <img src="<?= htmlspecialchars($bike['imagem'] ?: 'assets/exalt_lt.png') ?>" alt="<?= htmlspecialchars($bike['nome']) ?>">
                        <a href="#" class="buy-button" onclick="event.stopPropagation();">+BUY</a>
                        <?php if ($isPrivileged): ?>
                        <button class="add-button" onclick="event.stopPropagation(); abrirModalEdicao('<?= $bike['id'] ?>')">+</button>
                        <?php endif; ?>
                    </div>
                    <div class="bike-info">
                        <h3><?= htmlspecialchars($bike['nome']) ?></h3>
                        <p class="preco"><?= htmlspecialchars(formatarPrecoBR($bike['preco'])) ?></p>
                        <p class="descricao"><?= htmlspecialchars($bike['descricao']) ?></p>
                    </div>
                </div>
            <?php 
                $cardsExibidos++;
            endforeach; 
            
            // Preencher com cards vazios se necessário
            while ($cardsExibidos < $maxCards): 
            ?>
                <div class="bike-card">
                    <div class="bike-img">
                        <img src="assets/exalt_lt.png" alt="Adicionar nova bicicleta">
                        <div class="buy-button" style="opacity: 0.5; pointer-events: none;">+BUY</div>
                        <?php if ($isPrivileged): ?>
                        <button class="add-button" onclick="abrirModalCriacao()">+</button>
                        <?php endif; ?>
                    </div>
                    <div class="bike-info">
                        <h3>Adicione uma bicicleta</h3>
                        <p class="preco">Clique no + para criar</p>
                        <p class="descricao">Nenhuma bicicleta Gravel cadastrada ainda</p>
                    </div>
                </div>
            <?php 
                $cardsExibidos++;
            endwhile; 
            ?>
        </div>
            </div>
        </div>
    </section>
    
    <section class="s-ready-to-ride">
        <div class="ready-content">
            <div class="container">
                <div class="ready-text">
                    <h2>Pronto para pedalar?</h2>
                    <p>Pronto para pedalar? Daremos as melhores recomendações de galerias!</p>
                    <a href="mtb.php" class="explore">EXPLORE</a>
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
                            <label for="edit-descricao">Descrição:</label>
                            <textarea id="edit-descricao" name="descricao" rows="3"></textarea>
                        </div>
                        <div class="form-group">
                            <label for="edit-categoria">Categoria:</label>
                            <select id="edit-categoria" name="categoria">
                                <option value="MTB">MTB</option>
                                <option value="GRAVEL">GRAVEL</option>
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

document.addEventListener('DOMContentLoaded', function() {
    const editForm = document.getElementById('edit-form');
    if (editForm) {
        editForm.addEventListener('submit', function(e) {
            e.preventDefault();
            salvarBicicletaModal();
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

    // Fechar modal com ESC
    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            fecharModal();
        }
    });
});

function abrirModalCriacao() {
    abrirModalEdicao(null);
}

// Abre modal para editar ou criar bicicleta
async function abrirModalEdicao(bicicletaId) {
    currentModalId = bicicletaId;
    
    if (bicicletaId) {
        document.querySelector('#edit-guia h3').textContent = 'Editar Bicicleta';
        document.getElementById('edit-bicicleta-id').value = bicicletaId;

        try {
            const response = await fetch('index2.php?action=get_bicicleta&id=' + bicicletaId);
            const result = await response.json();
            
            if (result.sucesso) {
                const bike = result.bicicleta;
                document.getElementById('edit-nome').value = bike.nome || '';
                document.getElementById('edit-preco').value = bike.preco || '';
                document.getElementById('edit-descricao').value = bike.descricao || '';
                document.getElementById('edit-categoria').value = bike.categoria || 'MTB';
                document.getElementById('edit-imagem').value = bike.imagem || '';
                document.getElementById('edit-status').value = bike.status || 'atualizado';
                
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
        document.querySelector('#edit-guia h3').textContent = 'Criar Bicicleta';
        document.getElementById('edit-bicicleta-id').value = '';

        document.getElementById('edit-nome').value = '';
        document.getElementById('edit-preco').value = '';
        document.getElementById('edit-descricao').value = '';
        document.getElementById('edit-categoria').value = 'MTB';
        document.getElementById('edit-imagem').value = '';
        document.getElementById('edit-status').value = 'atualizado';
        
        document.getElementById('image-preview').style.display = 'none';
    }

    document.getElementById('edit-guia').style.display = 'block';
}

function fecharModal() {
    document.getElementById('edit-guia').style.display = 'none';
    currentModalId = null;
    document.getElementById('image-preview').style.display = 'none';
}

// Mostra preview da imagem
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

// Salva ou atualiza bicicleta
async function salvarBicicletaModal() {
    const nome = document.getElementById('edit-nome').value;
    const preco = document.getElementById('edit-preco').value;
    const descricao = document.getElementById('edit-descricao').value;
    const categoria = document.getElementById('edit-categoria').value;
    const imagem = document.getElementById('edit-imagem').value;
    const status = document.getElementById('edit-status').value;
    const bicicletaId = document.getElementById('edit-bicicleta-id').value;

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
        
        // Define URL baseado se é editar ou criar
        let url;
        if (bicicletaId) {
            url = `crud/update.php?id=${bicicletaId}`;
        } else {
            url = 'crud/create.php';
        }

        const response = await fetch(url, {
            method: 'POST',
            body: formData
        });

        if (response.ok) {
            const result = await response.json();
            if (result.sucesso) {
                const mensagem = bicicletaId ? 'Bicicleta atualizada com sucesso!' : 'Bicicleta criada com sucesso!';
                alert(mensagem);
                fecharModal();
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

// Limpa parâmetro de logout da URL
if (new URLSearchParams(window.location.search).get('logout') === 'success') {
    window.history.replaceState({}, document.title, window.location.pathname);
}

    </script>

    <script src="js/escolherbike.js"></script>
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>

    <script>
    AOS.init();
    
    // Slide de imagens do hero sincronizado com os dots
    (function(){
        const hero = document.querySelector('.s-hero .hero-bg');
        const dots = document.querySelectorAll('.flickity-page-dots .dot');
        const images = Array.from(dots).map(d => d.getAttribute('data-src')).filter(Boolean);
        let idx = Math.max(0, dots.length ? Array.from(dots).findIndex(d => d.classList.contains('is-selected')) : 0);
        let timer = null;

        function setSlide(newIdx){
            if (!hero || !images.length) return;
            idx = (newIdx + images.length) % images.length;
            hero.style.transition = 'opacity .35s ease';
            hero.style.opacity = '0';
            setTimeout(() => {
                hero.src = images[idx];
                hero.onload = () => { hero.style.opacity = '1'; };
            }, 180);
            dots.forEach(d => d.classList.remove('is-selected'));
            if (dots[idx]) dots[idx].classList.add('is-selected');
            restartAuto();
        }

        function next(){ setSlide(idx + 1); }

        function restartAuto(){
            if (timer) clearInterval(timer);
            timer = setInterval(next, 6000);
        }

        dots.forEach((dot, i) => {
            dot.addEventListener('click', () => setSlide(i));
        });

        if (hero && images.length){
            hero.src = images[idx];
            restartAuto();
        }
    })();
    </script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const buyButtons = document.querySelectorAll('.buy-button');
    
    buyButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            const card = this.closest('.bike-card');
            
            if (!card.hasAttribute('data-bike-id')) {
                return;
            }
            
            const bikeId = card.getAttribute('data-bike-id');
            const nome = card.querySelector('h3').textContent;
            const preco = card.querySelector('.preco').textContent;
            const descricao = card.querySelector('.descricao').textContent;
            const imagem = card.querySelector('.bike-img img').getAttribute('src');
            
            adicionarAoCarrinho(bikeId, nome, preco, descricao, imagem);
        });
    });
});
</script>

</body>

</html>