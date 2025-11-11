<?php
session_start();
require 'firebase.php';

// Verifica se usuário está logado
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php?erro=login_necessario');
    exit;
}

// Buscar dados do usuário
$userId = $_SESSION['user_id'];
$userData = null;

if (!$userId) {
    error_log("user_id não está definido na sessão: " . print_r($_SESSION, true));
    header('Location: login.php?erro=user_id_nao_definido');
    exit;
}

try {
    $userRef = $database->getReference("usuarios/$userId");
    $userData = $userRef->getValue();
    
    if (!$userData) {
        error_log("Usuário não encontrado no Firebase com ID: $userId");
        header('Location: login.php?erro=usuario_nao_encontrado');
        exit;
    }
    
    $temEndereco = !empty($userData['cep']) || !empty($userData['rua']) || !empty($userData['cidade']);
    
} catch (Exception $e) {
    error_log("Erro ao buscar usuário no Firebase: " . $e->getMessage());
    header('Location: login.php?erro=erro_busca_usuario');
    exit;
}

$page_title = "Checkout - Endereço de Entrega";
$page_charset = "UTF-8";
$page_lang = "pt-BR";

// Lista de estados brasileiros
$estados = [
    'AC' => 'Acre',
    'AL' => 'Alagoas',
    'AP' => 'Amapá',
    'AM' => 'Amazonas',
    'BA' => 'Bahia',
    'CE' => 'Ceará',
    'DF' => 'Distrito Federal',
    'ES' => 'Espírito Santo',
    'GO' => 'Goiás',
    'MA' => 'Maranhão',
    'MT' => 'Mato Grosso',
    'MS' => 'Mato Grosso do Sul',
    'MG' => 'Minas Gerais',
    'PA' => 'Pará',
    'PB' => 'Paraíba',
    'PR' => 'Paraná',
    'PE' => 'Pernambuco',
    'PI' => 'Piauí',
    'RJ' => 'Rio de Janeiro',
    'RN' => 'Rio Grande do Norte',
    'RS' => 'Rio Grande do Sul',
    'RO' => 'Rondônia',
    'RR' => 'Roraima',
    'SC' => 'Santa Catarina',
    'SP' => 'São Paulo',
    'SE' => 'Sergipe',
    'TO' => 'Tocantins'
];

require_once 'stripe_exemplo/config.php';
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Carbone | Endereço</title>
  <link rel="stylesheet" href="css/endereco.css"/>
  <link rel="shortcut icon" href="imgs/favicon.ico" type="image/x-icon">
  <!-- Stripe JavaScript libraryWS -->
  <script src="https://js.stripe.com/v3/"></script>
</head>

<body>
  <div class="container">
    <!-- Etapas de Progresso -->
    <div class="progress-container">
      <div class="progress-step active">
        <div class="step-circle">1</div>
        <span class="step-label">Endereço</span>
      </div>
      <div class="progress-line"></div>
      <div class="progress-step">
        <div class="step-circle">2</div>
        <span class="step-label">Pagamento</span>
      </div>
      <div class="progress-line"></div>
      <div class="progress-step">
        <div class="step-circle">3</div>
        <span class="step-label">Confirmação</span>
      </div>
    </div>

    <div class="checkout-content">
      <!-- Botão Voltar -->
      <button class="back-button" onclick="goBack()" aria-label="Voltar">
        <svg class="back-icon" viewBox="0 0 24 24" aria-hidden="true">
          <path d="M19 12H5m7-7l-7 7 7 7" stroke="currentColor" stroke-width="2" fill="none"/>
        </svg>
        Voltar
      </button>

      <div class="main-content">
        <div>
          <!-- Seção Endereço -->
          <section class="address-section" aria-labelledby="titulo-endereco">
            <h2 id="titulo-endereco" class="section-title">Endereço de Entrega</h2>

            <form class="address-form" id="addressForm" novalidate>

              <div class="form-group">
                <label for="cep">CEP *</label>
                <input
                  type="text"
                  id="cep"
                  placeholder="00000-000"
                  maxlength="9"
                  required
                  autocomplete="postal-code"
                />
              </div>

              <div class="form-group">
                <label for="street">Rua *</label>
                <input
                  type="text"
                  id="street"
                  placeholder="Nome da rua"
                  required
                  autocomplete="street-address"
                />
              </div>

              <div class="form-row">
                <div class="form-group">
                  <label for="number">Número *</label>
                  <input
                    type="text"
                    id="number"
                    placeholder="123"
                    required
                  />
                </div>

                <div class="form-group">
                  <label for="complement">Complemento</label>
                  <input
                    type="text"
                    id="complement"
                    placeholder="Apto, casa, etc."
                    autocomplete="address-line2"
                  />
                </div>
              </div>

              <div class="form-row">
                <div class="form-group">
                  <label for="neighborhood">Bairro *</label>
                  <input
                    type="text"
                    id="neighborhood"
                    placeholder="Nome do bairro"
                    required
                  />
                </div>

                <div class="form-group">
                  <label for="city">Cidade *</label>
                  <input
                    type="text"
                    id="city"
                    placeholder="Nome da cidade"
                    required
                    autocomplete="address-level2"
                  />
                </div>
              </div>

              <div class="form-group">
                <label for="state">Estado *</label>
                <select id="state" required autocomplete="address-level1">
                  <option value="">Selecione o estado</option>
                  <?php foreach ($estados as $codigo => $nome): ?>
                  <option value="<?php echo $codigo; ?>"><?php echo $nome; ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </form>
          </section>
        </div>

<aside class="delivery-section" aria-labelledby="titulo-entrega">
  <h2 id="titulo-entrega" class="section-title">Opções de Entrega</h2>

  <div class="delivery-options" role="radiogroup" aria-label="Opções de entrega">
    <label class="delivery-option active" data-option="standard">
      <input type="radio" name="delivery-option" value="standard" checked>
      <div class="delivery-info">
        <span class="radio-custom" aria-hidden="true"></span>
        <div class="delivery-details">
          <h4>Entrega Padrão</h4>
          <p>Receba em 3-5 dias úteis</p>
        </div>
      </div>
      <div class="delivery-price">R$5,00</div>
    </label>

    <label class="delivery-option" data-option="express">
      <input type="radio" name="delivery-option" value="express">
      <div class="delivery-info">
        <span class="radio-custom" aria-hidden="true"></span>
        <div class="delivery-details">
          <h4>Entrega Expressa</h4>
          <p>Receba em 1-2 dias úteis</p>
        </div>
      </div>
      <div class="delivery-price">R$12,00</div>
    </label>
  </div>

  <button type="button" class="continue-button" id="continueButton" 
  onclick="proceedToStripe();">
    Continuar - R$5,00
  </button>
</aside>
      </div>
    </div>
  </div>
  <script>
  window.userId = '<?php echo $userId; ?>';
  window.userData = <?php echo json_encode($userData); ?>;
  window.STRIPE_PUBLISHABLE_KEY = '<?php echo STRIPE_PUBLISHABLE_KEY; ?>';
  </script>
  <script src="js/endereco.js"></script>

</body>
</html>