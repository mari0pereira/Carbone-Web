// Estado global
let selectedDeliveryOption = 'standard';
let deliveryFee = 5.0;
let userId = null;
let userData = null;

// Função para prosseguir para o Stripe
async function proceedToStripe() {
  console.log("=== PROSSEGUINDO PARA STRIPE ===");
  
  // Validar formulário primeiro
  if (!validateForm()) {
    showMessage("Por favor, preencha todos os campos obrigatórios.", "error");
    return;
  }

  const continueButton = document.getElementById("continueButton");
  if (!continueButton) return;

  continueButton.classList.add("loading");
  continueButton.disabled = true;
  continueButton.textContent = "Processando...";

  try {
    // Salvar endereço primeiro
    console.log("Tentando salvar endereço...");
    await saveAddress();
    console.log("Endereço salvo com sucesso!");
    
    // Buscar dados do escolherbike do localStorage
    const carrinho = JSON.parse(localStorage.getItem('escolherbike')) || [];
    console.log("Carrinho encontrado:", carrinho);
    
    if (carrinho.length === 0) {
      showMessage("Seu carrinho está vazio!", "error");
      continueButton.classList.remove("loading");
      continueButton.disabled = false;
      continueButton.textContent = "Continuar";
      return;
    }

    // Calcular total do carrinho
    let totalCarrinho = 0;
    const carrinhoFormatado = carrinho.map(item => {
      // Limpar preço: remover tudo exceto números e ponto
      const preco = parseFloat(item.preco.toString().replace(/[^0-9.]/g, ''));
      const subtotal = preco * item.quantidade;
      totalCarrinho += subtotal;
      
      return {
        id: item.id,
        name: item.nome,
        price: preco,
        quantity: item.quantidade,
        description: item.descricao || ''
      };
    });

    // Adicionar frete ao total
    const { deliveryFee: finalDeliveryFee } = calculateTotal();
    const totalFinal = totalCarrinho + finalDeliveryFee;

    console.log("Total do carrinho:", totalCarrinho);
    console.log("Frete:", finalDeliveryFee);
    console.log("Total final:", totalFinal);

    // Metadata para Stripe
    const carrinhoS = carrinhoFormatado.map(item => ({
      id: item.id,
      name: item.name,
      price: item.price,
      quantity: item.quantity
    }));
    
    const stripeData = {
      checkoutSession: true,
      total: totalFinal,
      carrinho: carrinhoFormatado,
      carrinhoMetadata: carrinhoS,
      frete: finalDeliveryFee,
      endereco: JSON.parse(localStorage.getItem('deliveryAddress') || '{}')
    };

    console.log("Dados para Stripe:", stripeData);

    // Enviar para stripe_charge.php
    const response = await fetch('stripe_exemplo/stripe_charge.php', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
      },
      body: JSON.stringify(stripeData)
    });

    const result = await response.json();
    console.log("Resposta do Stripe:", result);

    if (result.status === 1 && result.sessionId) {
      console.log("✅ Sessão do Stripe criada com sucesso!");
      console.log("Session ID:", result.sessionId);
      
      const stripe = Stripe(window.STRIPE_PUBLISHABLE_KEY);
      
      const { error } = await stripe.redirectToCheckout({
        sessionId: result.sessionId
      });
      
      if (error) {
        console.error("❌ Erro ao redirecionar:", error);
        throw new Error(error.message);
      }
      
    } else {
      console.error("❌ Erro na resposta do Stripe:", result);
      throw new Error(result.error?.message || 'Erro ao criar sessão do Stripe');
    }

  } catch (error) {
    console.error("Erro ao prosseguir para Stripe:", error);
    continueButton.classList.remove("loading");
    continueButton.disabled = false;
    continueButton.textContent = "Continuar";
    showMessage("Erro ao processar pagamento: " + error.message, "error");
  }
}

// Inicialização
document.addEventListener("DOMContentLoaded", function () {
  userId = window.userId || null;
  userData = window.userData || {};
  
  console.log("=== PÁGINA CARREGADA ===");
  console.log("User ID:", userId);
  console.log("User Data:", userData);
  
  initializeEventListeners();
  updateTotal();
  loadSavedAddress();
});

// Listeners
function initializeEventListeners() {
  const cepInput = document.getElementById("cep");
  if (cepInput) {
    cepInput.addEventListener("input", formatCEP);
    cepInput.addEventListener("blur", searchCEP);
  }

  const deliveryOptions = document.querySelectorAll('input[name="delivery-option"]');
  deliveryOptions.forEach((option) => {
    option.addEventListener("change", handleDeliveryOptionChange);
  });

  const requiredFields = ['street', 'number', 'neighborhood', 'city', 'state', 'cep'];
  requiredFields.forEach(fieldId => {
    const field = document.getElementById(fieldId);
    if (field) {
      field.addEventListener('blur', () => validateField(field));
      field.addEventListener('input', () => clearFieldError(field));
    }
  });
}

// Formatação do CEP
function formatCEP() {
  const input = document.getElementById("cep");
  if (!input) return;
  
  let value = input.value.replace(/\D/g, "");
  
  if (value.length > 8) {
    value = value.substring(0, 8);
  }
  
  if (value.length > 5) {
    value = value.replace(/(\d{5})(\d{3})/, "$1-$2");
  }
  
  input.value = value;
}

// Buscar CEP usando ViaCEP
async function searchCEP() {
  const input = document.getElementById("cep");
  if (!input) return;
  
  const cep = input.value.replace(/\D/g, "");
  
  if (cep.length !== 8) return;
  
  // Mostrar loading
  const streetField = document.getElementById("street");
  const neighborhoodField = document.getElementById("neighborhood");
  const cityField = document.getElementById("city");
  const stateField = document.getElementById("state");
  
  if (streetField) streetField.value = "Buscando...";
  if (neighborhoodField) neighborhoodField.value = "Buscando...";
  if (cityField) cityField.value = "Buscando...";
  
  try {
    const response = await fetch(`https://viacep.com.br/ws/${cep}/json/`);
    const data = await response.json();
    
    if (!data.erro) {
      if (streetField) {
        streetField.value = data.logradouro || "";
        validateField(streetField);
      }
      if (neighborhoodField) {
        neighborhoodField.value = data.bairro || "";
        validateField(neighborhoodField);
      }
      if (cityField) {
        cityField.value = data.localidade || "";
        validateField(cityField);
      }
      if (stateField) {
        stateField.value = data.uf || "";
        validateField(stateField);
      }
      
      // Focar no campo número
      const numberField = document.getElementById("number");
      if (numberField) numberField.focus();
      
      showMessage("Endereço encontrado!", "success");
    } else {
      if (streetField) streetField.value = "";
      if (neighborhoodField) neighborhoodField.value = "";
      if (cityField) cityField.value = "";
      showMessage("CEP não encontrado.", "error");
    }
  } catch (error) {
    console.error("Erro ao buscar CEP:", error);
    if (streetField) streetField.value = "";
    if (neighborhoodField) neighborhoodField.value = "";
    if (cityField) cityField.value = "";
    showMessage("Erro ao buscar CEP.", "error");
  }
}

// Validação de campo individual
function validateField(field) {
  const formGroup = field.closest(".form-group");
  if (!formGroup) return false;
  
  const isValid = field.value.trim() !== "";
  
  if (isValid) {
    formGroup.classList.add("success");
    formGroup.classList.remove("error");
  } else {
    formGroup.classList.remove("success");
    formGroup.classList.add("error");
  }
  
  return isValid;
}

// Limpar erro de campo
function clearFieldError(field) {
  const formGroup = field.closest(".form-group");
  if (formGroup && field.value.trim()) {
    formGroup.classList.remove("error");
  }
}

// Troca opção de entrega
function handleDeliveryOptionChange(e) {
  const selectedValue = e.target.value;
  selectedDeliveryOption = selectedValue;

  document.querySelectorAll(".delivery-option").forEach((option) => {
    option.classList.remove("active");
  });
  e.target.closest(".delivery-option").classList.add("active");

  switch (selectedValue) {
    case 'standard':
      deliveryFee = 5.0;
      break;
    case 'express':
      deliveryFee = 12.0;
      break;
    default:
      deliveryFee = 5.0;
  }

  updateTotal();
}

// Calcular total
function calculateTotal() {
  return {
    deliveryFee: deliveryFee,
    total: deliveryFee
  };
}

// Atualizar total
function updateTotal() {
  const { deliveryFee: finalDeliveryFee } = calculateTotal();
  
  const continueButton = document.getElementById("continueButton");
  if (continueButton) {
    continueButton.textContent = `Continuar - ${finalDeliveryFee.toFixed(2)}`;
  }
}

// Validar formulário
function validateForm() {
  const requiredFields = [
    'street', 'number', 'neighborhood', 'city', 'state', 'cep'
  ];
  
  let isValid = true;
  
  requiredFields.forEach(fieldId => {
    const field = document.getElementById(fieldId);
    if (field) {
      const fieldValid = validateField(field);
      if (!fieldValid) {
        isValid = false;
      }
    }
  });
  
  return isValid;
}

// Salvar endereço
async function saveAddress() {
  console.log("=== INICIANDO SALVAMENTO ===");
  
  const addressData = {
    cep: document.getElementById("cep")?.value || "",
    rua: document.getElementById("street")?.value || "",
    numero: document.getElementById("number")?.value || "",
    complemento: document.getElementById("complement")?.value || "",
    bairro: document.getElementById("neighborhood")?.value || "",
    cidade: document.getElementById("city")?.value || "",
    estado: document.getElementById("state")?.value || "",
    deliveryOption: selectedDeliveryOption,
    deliveryFee: deliveryFee
  };
  
  console.log("Dados do endereço:", addressData);
  
  try {
    // Salvar no localStorage primeiro
    localStorage.setItem("deliveryAddress", JSON.stringify(addressData));
    console.log("✓ Endereço salvo no localStorage");
    
    const { total } = calculateTotal();
    localStorage.setItem("orderTotal", total.toFixed(2));
    console.log("✓ Total salvo:", total);
    
    // Salvar endereço no Firebase
    if (userId) {
      try {
        const formData = new FormData();
        formData.append('tipo_update', 'endereco');
        formData.append('cep', addressData.cep);
        formData.append('rua', addressData.rua);
        formData.append('numero', addressData.numero);
        formData.append('complemento', addressData.complemento);
        formData.append('bairro', addressData.bairro);
        formData.append('cidade', addressData.cidade);
        formData.append('estado', addressData.estado);

        console.log("🚀 Enviando endereço para update.php...");
        
        const response = await fetch('crud/update.php', {
          method: 'POST',
          body: formData
        });
        
        const result = await response.json();
        console.log("📥 Resposta do update.php:", result);
        
        if (result.sucesso) {
          console.log("✅ Endereço atualizado no Firebase com sucesso!");
        } else {
          console.warn("⚠ Erro ao salvar no Firebase:", result.mensagem);
        }
      } catch (firebaseError) {
        console.error("❌ Erro Firebase:", firebaseError);
      }
    }
    
    return true;
  } catch (error) {
    console.error('❌ Erro ao salvar endereço:', error);
    throw error;
  }
}

// Carregar endereço salvo
function loadSavedAddress() {
  try {
    console.log("=== CARREGANDO ENDEREÇO ===");
    console.log("UserData disponível:", userData);
    
    if (userData && (userData.cep || userData.rua || userData.cidade)) {
      console.log("🎯 Carregando endereço do Firebase:", userData);
      
      const fieldMapping = {
        'cep': 'cep',
        'rua': 'street',
        'numero': 'number',
        'complemento': 'complement',
        'bairro': 'neighborhood',
        'cidade': 'city',
        'estado': 'state'
      };
      
      let camposPreenchidos = 0;
      Object.keys(fieldMapping).forEach(key => {
        const fieldId = fieldMapping[key];
        const field = document.getElementById(fieldId);
        if (field && userData[key]) {
          field.value = userData[key];
          validateField(field);
          camposPreenchidos++;
        }
      });
      
      console.log(`✅ Endereço carregado do Firebase (${camposPreenchidos} campos)`);
    }
  } catch (error) {
    console.error("❌ Erro ao carregar endereço:", error);
  }
}

// Mensagens temporárias
function showMessage(message, type) {
  const messageEl = document.createElement("div");
  messageEl.className = `message ${type}`;
  messageEl.textContent = message;
  messageEl.style.cssText = `
    position: fixed;
    top: 20px;
    right: 20px;
    padding: 12px 16px;
    border-radius: 8px;
    font-weight: 500;
    z-index: 1000;
    animation: fadeIn 0.3s ease;
    background: #1f1f1f;
    color: #e0e0e0;
    border: 1px solid #3a3a3a;
  `;

  if (type === 'success') {
    messageEl.style.borderColor = '#1e40af';
    messageEl.style.color = '#1e40af';
  } else if (type === 'error') {
    messageEl.style.borderColor = '#ff6b6b';
    messageEl.style.color = '#ff6b6b';
  }

  document.body.appendChild(messageEl);
  setTimeout(() => messageEl.remove(), 3000);
}

// Navegação
function goBack() {
  window.history.back();
}