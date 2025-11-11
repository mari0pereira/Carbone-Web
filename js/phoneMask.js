/**
 * Format phone - Máscara brasileira (00) 00000-0000 ou (00) 0000-0000
 * @param {string} str - The phone number.
 * @returns {string} Formated phone.
 */
function formatPhone(str) {
    // Remove tudo que não é número
    const numbers = str.replace(/\D/g, '');
    
    // Limita a 11 dígitos (telefone com DDD)
    const limitedNumbers = numbers.slice(0, 11);
    
    // Aplica a máscara baseada no tamanho
    if (limitedNumbers.length <= 2) {
        return limitedNumbers.length > 0 ? `(${limitedNumbers}` : '';
    } else if (limitedNumbers.length <= 7) {
        return `(${limitedNumbers.slice(0, 2)}) ${limitedNumbers.slice(2)}`;
    } else if (limitedNumbers.length <= 10) {
        // Telefone fixo: (00) 0000-0000
        return `(${limitedNumbers.slice(0, 2)}) ${limitedNumbers.slice(2, 6)}-${limitedNumbers.slice(6)}`;
    } else {
        // Celular: (00) 00000-0000
        return `(${limitedNumbers.slice(0, 2)}) ${limitedNumbers.slice(2, 7)}-${limitedNumbers.slice(7)}`;
    }
}

/**
 * Inicializa a máscara de telefone em um input
 * @param {string|HTMLElement} inputId - ID do input ou elemento HTML
 */
function initPhoneMask(inputId) {
    const input = typeof inputId === 'string' ? document.getElementById(inputId) : inputId;
    if (!input) return;
    
    // Remove event listeners anteriores para evitar duplicação
    const newInput = input.cloneNode(true);
    input.parentNode.replaceChild(newInput, input);
    
    // Aplica a máscara no input
    newInput.addEventListener('input', function(e) {
        e.target.value = formatPhone(e.target.value);
    });
    
    // Aplica máscara se já tiver valor
    if (newInput.value) {
        newInput.value = formatPhone(newInput.value);
    }
    
    return newInput;
}

// Auto-inicializa em todos os inputs de telefone quando o DOM estiver pronto
document.addEventListener('DOMContentLoaded', function() {
    // Busca todos os inputs do tipo tel ou com id/name que contenham 'telefone' ou 'phone'
    const phoneInputs = document.querySelectorAll('input[type="tel"], input[id*="telefone"], input[name*="telefone"], input[id*="phone"], input[name*="phone"]');
    phoneInputs.forEach(input => {
        initPhoneMask(input);
    });
});