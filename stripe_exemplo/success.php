<?php
session_start();
// Include configuration file 
require_once 'config.php';

$session_id = $_GET['session_id'];   

// Include Stripe PHP library 
require_once 'stripe-php/init.php';

// Set API key
\Stripe\Stripe::setApiKey(STRIPE_API_KEY);

// Fetch the Checkout Session to display the JSON result on the success page
try {
    $checkout_session = \Stripe\Checkout\Session::retrieve($session_id);
}catch(Exception $e) { 
    $api_error = $e->getMessage(); 
}

if ($checkout_session->payment_status === 'paid') {
    $clienteId = $checkout_session->metadata->cliente_id ?? $_SESSION['user_id'] ?? '1';
    $total = $checkout_session->metadata->total ?? ($checkout_session->amount_total / 100);
    $carrinho = json_decode($checkout_session->metadata->carrinho ?? '[]', true);
    
    // Buscar dados do usuário no Firebase
    try {
        $userRef = $database->getReference("usuarios/$clienteId");
        $userData = $userRef->getValue();
        
        if ($userData) {
            // Criar pedido no Firebase
            $pedidoData = [
                'user_id' => $clienteId,
                'user_name' => $userData['nome'] ?? 'Usuário',
                'user_email' => $userData['email'] ?? '',
                'user_telefone' => $userData['telefone'] ?? '',
                'session_id' => $session_id,
                'stripe_payment_intent' => $checkout_session->payment_intent,
                'total' => $total,
                'carrinho' => $carrinho,
                'status' => 'pago',
                'metodo_pagamento' => 'cartao_credito',
                'endereco_entrega' => [
                    'cep' => $userData['cep'] ?? '',
                    'rua' => $userData['rua'] ?? '',
                    'numero' => $userData['numero'] ?? '',
                    'complemento' => $userData['complemento'] ?? '',
                    'bairro' => $userData['bairro'] ?? '',
                    'cidade' => $userData['cidade'] ?? '',
                    'estado' => $userData['estado'] ?? ''
                ],
                'data_criacao' => date('Y-m-d H:i:s'),
                'data_atualizacao' => date('Y-m-d H:i:s')
            ];
            
            // Salvar pedido no Firebase
            $pedidosRef = $database->getReference('pedidos');
            $novoPedidoRef = $pedidosRef->push($pedidoData);
            $pedidoId = $novoPedidoRef->getKey();
            
            // Atualizar histórico do usuário
            $userData['ultimo_pedido'] = $pedidoId;
            $userData['data_atualizacao'] = date('Y-m-d H:i:s');
            $userRef->set($userData);
            
            $success = true;
            $message = 'Pagamento realizado com sucesso!';
            
        } else {
            $success = false;
            $message = 'Usuário não encontrado.';
        }
        
    } catch (Exception $e) {
        $success = false;
        $message = 'Erro ao processar pedido: ' . $e->getMessage();
    }
    
} else {
    $success = false;
    $message = 'Pagamento não foi processado corretamente.';
}
?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
<title>Carbone | <?php echo $success ? 'Pagamento Confirmado' : 'Erro no Pagamento'; ?></title>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="/css/success.css">
<link rel="shortcut icon" href="/imgs/favicon.ico" type="image/x-icon">
</head>

<body>

<header id="header">
    <div class="container">
        <div class="left">
            <nav>
                <ul>
                    <li><a href="/mtb.php">MTB</a></li>
                    <li><a href="/gravel.php">GRAVEL</a></li>
                </ul>
            </nav>
        </div>
        <div class="logo">
            <a href="/index2.php">
                <img src="/imgs/spinner.svg" alt="Logo">
            </a>
        </div>
        <div class="right-content">
            <?php if(isset($_SESSION['user']) && !empty($_SESSION['user'])): ?>
                <a href="/perfil.php" target="_parent">Perfil</a>
            <?php else: ?>
                <a href="/login.php" target="_parent">Login</a>
            <?php endif; ?>
        </div>
    </div>
</header>

<main class="main-content">
    <div class="payment-section">
        <?php if ($success): ?>
            <div class="success-message">
                <div class="success-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20 6L9 17l-5-5"/>
                    </svg>
                </div>
                <h2>Pagamento Confirmado!</h2>
                <p><?php echo $message; ?></p>
                <p>Seu pedido foi processado com sucesso e você receberá um email de confirmação em breve.</p>
                
                <div class="order-details">
                    <h3>Detalhes do Pedido</h3>
                    <p>
                        <strong>ID da Sessão:</strong>
                        <span><?php echo htmlspecialchars(substr($session_id, 0, 20)) . '...'; ?></span>
                    </p>
                    <p>
                        <strong>Total Pago:</strong>
                        <span>R$ <?php echo number_format($total, 2, ',', '.'); ?></span>
                    </p>
                    <p>
                        <strong>Data:</strong>
                        <span><?php echo date('d/m/Y H:i'); ?></span>
                    </p>
                </div>
                
                <div class="action-buttons">
                    <a href="../perfil.php" class="btn-primary">Ir para Perfil</a>
                    <a href="../index2.php" class="btn-secondary">Continuar Comprando</a>
                </div>
            </div>
        <?php else: ?>
            <div class="error-message">
                <div class="error-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"/>
                        <line x1="15" y1="9" x2="9" y2="15"/>
                        <line x1="9" y1="9" x2="15" y2="15"/>
                    </svg>
                </div>
                <h2>Erro no Pagamento</h2>
                <p><?php echo $message; ?></p>
                <p>Ocorreu um problema ao processar seu pagamento. Por favor, tente novamente ou entre em contato com o suporte.</p>
                
                <div class="action-buttons">
                    <a href="/stripe_exemplo/escolherbike.php" class="btn-primary">Tentar Novamente</a>
                    <a href="/index2.php" class="btn-secondary">Voltar ao Início</a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</main>

<footer class="footer">
    <div class="container">
        <div class="footer-content">
            <div class="footer-links">
                <a href="#">Privacidade</a>
                <a href="#">Termos & Condições</a>
                <a href="#">Termos de Uso</a>
                <a href="../sobre.php">Sobre Nós</a>
            </div>
        
            <div class="copyright">
                <p>@2025 - Carbone</p>
            </div>
        </div>
    </div>
</footer>

<script>
    // Limpar carrinho do localStorage após pagamento bem-sucedido
    <?php if ($success): ?>
        localStorage.removeItem('escolherbike');
        localStorage.removeItem('deliveryOption');
        localStorage.removeItem('deliveryAddress');
        localStorage.removeItem('couponApplied');
        localStorage.removeItem('stripeSessionId');
        localStorage.removeItem('paymentTotal');
    <?php endif; ?>
</script>

</body>
</html>