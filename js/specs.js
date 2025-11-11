const bikeImages = [
  'https://images.unsplash.com/photo-1576435728678-68d0fbf94e91?w=1200&h=800&fit=crop',
  'https://images.unsplash.com/photo-1511994714008-b6fa89c61a6f?w=1200&h=800&fit=crop',
  'https://images.unsplash.com/photo-1517649763962-0c623066013b?w=1200&h=800&fit=crop',
  'https://images.unsplash.com/photo-1571333250630-f0230c320b6d?w=1200&h=800&fit=crop'
];

let currentImageIndex = 0;
let allBikeImages = []; // Array que vai conter a imagem principal + mais imagens

const searchBtn = document.getElementById('searchBtn');
const searchPanel = document.getElementById('searchPanel');
const searchInput = document.getElementById('searchInput');
const prevBtn = document.getElementById('prevBtn');
const nextBtn = document.getElementById('nextBtn');
const bikeImage = document.getElementById('bikeImage');
const imageDots = document.getElementById('imageDots');

if (searchBtn && searchPanel && searchInput) {
  searchBtn.addEventListener('click', () => {
    searchPanel.classList.toggle('active');
    if (searchPanel.classList.contains('active')) {
      setTimeout(() => searchInput.focus(), 100);
    }
  });
}

function createDots() {
  if (!imageDots) return;
  
  // Usar allBikeImages se disponível, senão usar bikeImages padrão
  const imagesToUse = allBikeImages.length > 0 ? allBikeImages : bikeImages;
  
  imageDots.innerHTML = '';
  imagesToUse.forEach((_, index) => {
    const dot = document.createElement('div');
    dot.className = `dot ${index === currentImageIndex ? 'active' : ''}`;
    dot.addEventListener('click', () => {
      currentImageIndex = index;
      updateImage();
    });
    imageDots.appendChild(dot);
  });
}

function updateImage() {
  if (!bikeImage || !imageDots) return;
  
  const imagesToUse = allBikeImages.length > 0 ? allBikeImages : bikeImages;
  bikeImage.src = imagesToUse[currentImageIndex];

  const dots = imageDots.querySelectorAll('.dot');
  dots.forEach((dot, index) => {
    if (index === currentImageIndex) {
      dot.classList.add('active');
    } else {
      dot.classList.remove('active');
    }
  });
}

if (prevBtn) {
  prevBtn.addEventListener('click', () => {
    const imagesToUse = allBikeImages.length > 0 ? allBikeImages : bikeImages;
    currentImageIndex = (currentImageIndex - 1 + imagesToUse.length) % imagesToUse.length;
    updateImage();
  });
}

if (nextBtn) {
  nextBtn.addEventListener('click', () => {
    const imagesToUse = allBikeImages.length > 0 ? allBikeImages : bikeImages;
    currentImageIndex = (currentImageIndex + 1) % imagesToUse.length;
    updateImage();
  });
}

const sizeButtons = document.querySelectorAll('.size-btn');
sizeButtons.forEach(btn => {
  btn.addEventListener('click', () => {
    const parent = btn.closest('.size-buttons');
    const siblingSizeButtons = parent.querySelectorAll('.size-btn');
    siblingSizeButtons.forEach(b => b.classList.remove('size-btn-active'));
    btn.classList.add('size-btn-active');
  });
});

createDots();

// Inicializar imagens do produto (chamado após o DOM carregar)
function initBikeImages() {
    if (typeof window.bikeMainImage !== 'undefined' && typeof window.bikeMaisImagens !== 'undefined') {
        allBikeImages = [];
        
        // Adicionar imagem principal
        if (window.bikeMainImage && window.bikeMainImage.trim() !== '') {
            allBikeImages.push(window.bikeMainImage);
        }
        
        // Adicionar mais imagens
        if (Array.isArray(window.bikeMaisImagens)) {
            window.bikeMaisImagens.forEach(img => {
                if (img && img.trim() !== '') {
                    allBikeImages.push(img);
                }
            });
        }
        
        // Se tiver imagens, atualizar o carrossel
        if (allBikeImages.length > 0) {
            currentImageIndex = 0;
            createDots();
            updateImage();
        }
    }
}

// Chamar após DOM carregar
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initBikeImages);
} else {
    initBikeImages();
}

// Modal Specs Functions
let currentBikeId = null;

window.abrirModalSpecs = function(bikeId) {
    console.log('Abrindo modal para bike:', bikeId);
    
    currentBikeId = bikeId;
    const modalSpecsInput = document.getElementById('specs-bike-id');
    const modalSpecs = document.getElementById('modal-specs');
    
    if (!modalSpecs) {
        console.error('Modal #modal-specs não encontrado!');
        return;
    }
    
    if (modalSpecsInput) {
        modalSpecsInput.value = bikeId;
    }
    
    carregarEspecificacoes(bikeId);
    modalSpecs.style.display = 'block';
    console.log('Modal aberto');
}

window.fecharModalSpecs = function() {
    console.log('Fechando modal');
    const modalSpecs = document.getElementById('modal-specs');
    if (modalSpecs) {
        modalSpecs.style.display = 'none';
    }
    currentBikeId = null;
}

async function carregarEspecificacoes(bikeId) {
    try {
        console.log('Carregando especificações para bike:', bikeId);
        const response = await fetch(`specs.php?action=get_specs&id=${bikeId}`);
        const data = await response.json();
        
        console.log('Dados recebidos:', data);
        
        if (data.sucesso) {
            const bike = data.bike;
            window.bikeInfo = bike;
            
            const isMTB = bike.categoria === 'MTB';
            
            // Atualizar categoria oculta
            const categoriaInput = document.getElementById('specs-categoria');
            if (categoriaInput) categoriaInput.value = bike.categoria;
            
            // Preencher campos fixos somente leitura
            const fixoNome = document.getElementById('fixo-nome');
            const fixoPreco = document.getElementById('fixo-preco');
            const fixoCategoria = document.getElementById('fixo-categoria');
            if (fixoNome) fixoNome.value = bike.nome || '';
            if (fixoPreco) fixoPreco.value = bike.preco || '';
            if (fixoCategoria) fixoCategoria.value = bike.categoria || '';
            
            // Atualizar label da suspensão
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
            
            // Limpar containers
            const coresContainer = document.getElementById('cores-container');
            const tamanhosContainer = document.getElementById('tamanhos-container');
            
            if (coresContainer) coresContainer.innerHTML = '';
            if (tamanhosContainer) tamanhosContainer.innerHTML = '';
            
            // Carregar cores
            if (bike.cor && bike.cor.length > 0) {
                bike.cor.forEach(cor => adicionarCor(cor.nome, cor.hex));
            }
            
            // Carregar tamanhos
            if (bike.tamanho && bike.tamanho.length > 0) {
                bike.tamanho.forEach(tam => adicionarTamanho(tam));
            }
            
            // Preencher campos de especificações PADRONIZADAS
            const especsPadronizadas = [
                'quadro',
                'suspensao',
                'caixa',
                'cambio',
                'corrente',
                'pedivela',
                'cassete',
                'freios',
                'roda-dianteira',
                'roda-traseira',
                'pneu',
                'guidao',
                'mesa',
                'selim',
                'canote'
            ];
            
            // Campos específicos de MTB
            const especsMTB = ['amortecedor', 'movimento'];
            
            if (bike.especificacoes) {
                console.log('Especificações encontradas:', bike.especificacoes);
                
                // Processar especificações padronizadas
                especsPadronizadas.forEach(specId => {
                    const input = document.getElementById(`spec-${specId}`);
                    if (input && bike.especificacoes[specId]) {
                        input.value = bike.especificacoes[specId];
                        console.log(`Carregado spec-${specId}:`, bike.especificacoes[specId]);
                    }
                });
                
                // Processar especificações de MTB (se aplicável)
                if (isMTB) {
                    especsMTB.forEach(specId => {
                        const input = document.getElementById(`spec-${specId}`);
                        if (input && bike.especificacoes[specId]) {
                            input.value = bike.especificacoes[specId];
                            console.log(`Carregado spec-${specId}:`, bike.especificacoes[specId]);
                        }
                    });
                }
            } else {
                console.log('Nenhuma especificação encontrada para esta bike');
            }
            
            // Carregar imagem de geometria
            const geometriaImagem = bike.geometria_imagem || '';
            const geometriaInput = document.getElementById('geometria-imagem');
            if (geometriaInput) {
                geometriaInput.value = geometriaImagem;
                if (geometriaImagem) {
                    previewGeometriaImage(geometriaImagem);
                }
            }
            
            // Carregar mais imagens
            const maisImagensContainer = document.getElementById('mais-imagens-container');
            if (maisImagensContainer) {
                maisImagensContainer.innerHTML = '';
            }
            
            if (bike.maisImagens && Array.isArray(bike.maisImagens) && bike.maisImagens.length > 0) {
                bike.maisImagens.forEach(url => {
                    if (url && url.trim() !== '') {
                        adicionarMaisImagem(url);
                    }
                });
            }
            
            atualizarContadorMaisImagens();
            
            console.log('Especificações carregadas com sucesso');
        }
    } catch (error) {
        console.error('Erro ao carregar especificações:', error);
    }
}

function adicionarCor(nome = '', hex = '#000000') {
    const container = document.getElementById('cores-container');
    if (!container) return;
    
    const row = document.createElement('div');
    row.className = 'item-row';
    row.innerHTML = `
        <div class="form-group">
            <label>Nome da Cor:</label>
            <input type="text" name="cor_nome[]" value="${escapeHtml(nome)}" placeholder="Ex: Preto Fosco">
        </div>
        <div class="form-group">
            <label>Código Hex:</label>
            <input type="color" name="cor_hex[]" value="${hex}">
        </div>
        <button type="button" class="remove-item-btn" onclick="removerItem(this)">Remover</button>
    `;
    
    container.appendChild(row);
}

function adicionarTamanho(valor = '') {
    const container = document.getElementById('tamanhos-container');
    if (!container) return;
    
    const row = document.createElement('div');
    row.className = 'item-row';
    row.innerHTML = `
        <div class="form-group">
            <label>Tamanho:</label>
            <input type="text" name="tamanho[]" value="${escapeHtml(valor)}" placeholder="Ex: MD, LG, XL">
        </div>
        <button type="button" class="remove-item-btn" onclick="removerItem(this)">Remover</button>
    `;
    
    container.appendChild(row);
}

window.adicionarCor = adicionarCor;
window.adicionarTamanho = adicionarTamanho;

// Função para adicionar mais imagens (máximo 5)
function adicionarMaisImagem(url = '') {
    const container = document.getElementById('mais-imagens-container');
    if (!container) return;
    
    // Verificar quantidade atual
    const currentCount = container.querySelectorAll('.item-row').length;
    if (currentCount >= 5) {
        alert('Máximo de 5 imagens adicionais atingido!');
        return;
    }
    
    const row = document.createElement('div');
    row.className = 'item-row';
    row.innerHTML = `
        <div class="form-group" style="flex: 1;">
            <label>URL da Imagem ${currentCount + 1}:</label>
            <input type="url" name="mais_imagens[]" value="${escapeHtml(url)}" placeholder="https://exemplo.com/imagem${currentCount + 1}.jpg" onchange="previewMaisImagem(this)">
        </div>
        <div class="preview-mini" style="width: 80px; height: 60px; margin-left: 8px; display: ${url ? 'block' : 'none'};">
            <img src="${url}" alt="Preview" style="width: 100%; height: 100%; object-fit: cover; border-radius: 4px; border: 1px solid #e5e7eb;">
        </div>
        <button type="button" class="remove-item-btn" onclick="removerMaisImagem(this)">Remover</button>
    `;
    
    container.appendChild(row);
    atualizarContadorMaisImagens();
}

function removerMaisImagem(btn) {
    btn.parentElement.remove();
    atualizarContadorMaisImagens();
    
    // Renumerar labels
    const container = document.getElementById('mais-imagens-container');
    const rows = container.querySelectorAll('.item-row');
    rows.forEach((row, index) => {
        const label = row.querySelector('label');
        if (label) {
            label.textContent = `URL da Imagem ${index + 1}:`;
        }
        const input = row.querySelector('input');
        if (input && !input.value) {
            input.placeholder = `https://exemplo.com/imagem${index + 1}.jpg`;
        }
    });
}

function atualizarContadorMaisImagens() {
    const container = document.getElementById('mais-imagens-container');
    const btn = document.getElementById('btn-add-mais-imagem');
    
    if (!container || !btn) return;
    
    const count = container.querySelectorAll('.item-row').length;
    btn.textContent = `+ Adicionar Imagem (${count}/5)`;
    
    if (count >= 5) {
        btn.disabled = true;
        btn.style.opacity = '0.5';
        btn.style.cursor = 'not-allowed';
    } else {
        btn.disabled = false;
        btn.style.opacity = '1';
        btn.style.cursor = 'pointer';
    }
}

function previewMaisImagem(input) {
    const row = input.closest('.item-row');
    if (!row) return;
    
    let preview = row.querySelector('.preview-mini');
    if (!preview) {
        preview = document.createElement('div');
        preview.className = 'preview-mini';
        preview.style.cssText = 'width: 80px; height: 60px; margin-left: 8px;';
        input.parentElement.after(preview);
    }
    
    const url = input.value.trim();
    if (!url) {
        preview.style.display = 'none';
        return;
    }
    
    preview.innerHTML = `<img src="${url}" alt="Preview" style="width: 100%; height: 100%; object-fit: cover; border-radius: 4px; border: 1px solid #e5e7eb;">`;
    
    const img = preview.querySelector('img');
    img.onload = function() {
        preview.style.display = 'block';
    };
    img.onerror = function() {
        preview.style.display = 'none';
    };
}

window.adicionarMaisImagem = adicionarMaisImagem;
window.removerMaisImagem = removerMaisImagem;

window.removerItem = function(btn) {
    btn.parentElement.remove();
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

document.addEventListener('DOMContentLoaded', function() {
    console.log('DOM Loaded');
    
    const geometriaInput = document.getElementById('geometria-imagem');
    if (geometriaInput) {
        geometriaInput.addEventListener('input', function() {
            previewGeometriaImage(this.value);
        });
    }
    
    // Adicionar listener para o botão de adicionar mais imagens
    const btnAddMaisImagem = document.getElementById('btn-add-mais-imagem');
    if (btnAddMaisImagem) {
        console.log('Botão de adicionar mais imagens encontrado');
        btnAddMaisImagem.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            console.log('Botão de adicionar mais imagens clicado');
            adicionarMaisImagem();
        });
    }
    
    const specsForm = document.getElementById('specs-form');
    if (specsForm) {
        console.log('Form specs-form encontrado');
        specsForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            console.log('Submit do form interceptado');
            await salvarEspecificacoes();
        });
    } else {
        console.error('Form specs-form NÃO encontrado!');
    }
    
    const modal = document.getElementById('modal-specs');
    if (modal) {
        modal.addEventListener('click', function(e) {
            if (e.target === this) {
                window.fecharModalSpecs();
            }
        });
    }
    
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            window.fecharModalSpecs();
        }
    });
});

async function salvarEspecificacoes() {
    console.log('Iniciando salvamento de especificações...');
    const bikeId = document.getElementById('specs-bike-id').value;
    const categoria = document.getElementById('specs-categoria').value;
    const isMTB = categoria === 'MTB';
    
    if (!bikeId) {
        alert('ID da bicicleta não encontrado.');
        return;
    }
    
    console.log('Bike ID:', bikeId, 'Categoria:', categoria);
    
    const modal = document.getElementById('modal-specs');
    
    // Coletar cores
    const coresNomes = Array.from(modal.querySelectorAll('input[name="cor_nome[]"]')).map(i => i.value);
    const coresHex = Array.from(modal.querySelectorAll('input[name="cor_hex[]"]')).map(i => i.value);
    const cores = coresNomes.map((nome, idx) => ({
        nome: nome,
        hex: coresHex[idx]
    })).filter(c => c.nome.trim() !== '');
    
    // Coletar tamanhos
    const tamanhos = Array.from(modal.querySelectorAll('input[name="tamanho[]"]'))
        .map(i => i.value.trim())
        .filter(t => t !== '');
    
    // Coletar especificações PADRONIZADAS
    const especificacoes = {};
    
    // Campos comuns a TODOS
    const camposComuns = [
        'quadro',
        'suspensao',
        'caixa',
        'cambio',
        'corrente',
        'pedivela',
        'cassete',
        'freios',
        'roda-dianteira',
        'roda-traseira',
        'pneu',
        'guidao',
        'mesa',
        'selim',
        'canote'
    ];
    
    camposComuns.forEach(campo => {
        const input = document.getElementById(`spec-${campo}`);
        if (input && input.value.trim()) {
            especificacoes[campo] = input.value.trim();
        }
    });
    
    // Campos específicos de MTB
    if (isMTB) {
        const camposMTB = ['amortecedor', 'movimento'];
        camposMTB.forEach(campo => {
            const input = document.getElementById(`spec-${campo}`);
            if (input && input.value.trim()) {
                especificacoes[campo] = input.value.trim();
            }
        });
    }
    
    const geometriaImagem = document.getElementById('geometria-imagem').value.trim();
    
    // Coletar mais imagens (máximo 5)
    const maisImagensInputs = Array.from(modal.querySelectorAll('input[name="mais_imagens[]"]'));
    const maisImagens = maisImagensInputs
        .map(i => i.value.trim())
        .filter(url => url !== '')
        .slice(0, 5); // Garantir máximo de 5
    
    // Preparar dados para envio
    const formData = new FormData();
    formData.append('bike_id', bikeId);
    formData.append('cor', JSON.stringify(cores));
    formData.append('tamanho', JSON.stringify(tamanhos));
    formData.append('especificacoes', JSON.stringify(especificacoes));
    formData.append('geometria_imagem', geometriaImagem);
    formData.append('maisImagens', JSON.stringify(maisImagens));
    
    console.log('Dados coletados:', {
        bikeId,
        categoria,
        cores,
        tamanhos,
        especificacoes,
        geometriaImagem,
        maisImagens
    });
    
    try {
        const response = await fetch('crud/update.php?action=update_specs', {
            method: 'POST',
            body: formData
        });
        
        console.log('Resposta recebida:', response.status);
        const result = await response.json();
        console.log('Resultado:', result);
        
        if (result.sucesso) {
            alert('Especificações salvas com sucesso!');
            window.fecharModalSpecs();
            setTimeout(() => {
                window.location.reload();
            }, 500);
        } else {
            alert('Erro ao salvar: ' + result.mensagem);
        }
    } catch (error) {
        console.error('Erro ao salvar especificações:', error);
        alert('Erro ao salvar especificações. Tente novamente.');
    }
}

function previewGeometriaImage(url) {
    const preview = document.getElementById('geometria-preview');
    const img = document.getElementById('geometria-preview-img');
    
    if (!preview || !img) return;
    
    if (!url || url.trim() === '') {
        preview.style.display = 'none';
        return;
    }
    
    const urlPattern = /^https?:\/\/.+\.(jpg|jpeg|png|gif|webp|svg)(\?.*)?$/i;
    
    if (urlPattern.test(url)) {
        img.src = url;
        img.onload = function() {
            preview.style.display = 'block';
        };
        img.onerror = function() {
            preview.style.display = 'none';
        };
    } else {
        if (url.includes('http') || url.includes('www')) {
            preview.style.display = 'none';
        }
    }
}