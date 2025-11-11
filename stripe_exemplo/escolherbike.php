<?php
session_start();
// Conexão com o Firebase
require_once 'config.php'; 
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
<title>Carbone | Carrinho</title>
<meta charset="utf-8">
<!-- Stripe JavaScript library -->
<script src="https://js.stripe.com/v3/"></script>
<link href="/css/escolherbike.css" rel="stylesheet">
<link rel="shortcut icon" href="../imgs/favicon.ico" type="image/x-icon">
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
        <div class="right-content">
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
    <div class="section-hero">
        <section class="payment-section">
            <h1>Carrinho</h1>
            <div class="cart-container">
                <div id="cart-items">
                    <!-- Itens do carrinho serão carregados via JavaScript -->
                </div>
            </div>
        </section>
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

<script src="../js/escolherbike.js"></script>

</body>
</html>