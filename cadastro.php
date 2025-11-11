<?php
require 'firebase.php';

$message = '';
$formData = ['nome' => '', 'email' => '', 'telefone' => ''];

// Processa o formulário de cadastro
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['password'] ?? '';
    $telefone = trim($_POST['telefone'] ?? '');
    
    // Mantém dados para reexibir em caso de erro
    $formData = [
        'nome' => $nome,
        'email' => $email,
        'telefone' => $telefone
    ];

    // Valida campos obrigatórios
    if (!$nome || !$email || !$senha || !$telefone) {
        $message = 'Preencha todos os campos.';
    } else {
        // Verifica se o email já existe
        $usuarios = $database->getReference('usuarios')->getValue() ?? [];
        $emailExists = false;
        if ($usuarios) {
            foreach ($usuarios as $user) {
                if (isset($user['email']) && $user['email'] === $email) {
                    $emailExists = true;
                    break;
                }
            }
        }
        if ($emailExists) {
            $message = 'Este email já está cadastrado.';
        } else {
            // Validar senha (deve ter maiúscula, número e caractere especial)
            $senhaValida = true;
            $errosSenha = [];
            if (!preg_match('/[A-Z]/', $senha)) $errosSenha[] = 'A senha deve conter ao menos uma letra maiúscula.';
            if (!preg_match('/[0-9]/', $senha)) $errosSenha[] = 'A senha deve conter ao menos um número.';
            if (!preg_match('/[!@#$%^&*()_+\-=\[\]{};:\'"\\|,.<>\/?]/', $senha)) $errosSenha[] = 'A senha deve conter ao menos um caractere especial.';
            if ($errosSenha) {
                $senhaValida = false;
                $message = implode(' ', $errosSenha);
            }
            if ($senhaValida) {
                // Cria hash da senha e salva no Firebase
                $senhaHash = password_hash($senha, PASSWORD_DEFAULT);
                
                $database->getReference('usuarios')->push([
                    'nome' => $nome,
                    'email' => $email,
                    'senha' => $senhaHash,
                    'telefone' => $telefone,
                    'tipo' => 'cliente',
                    'data_criacao' => date('Y-m-d H:i:s')
                ]);
                
                header('Location: login.php?cadastro=ok');
                exit;
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Carbone | Cadastro</title>
    <link rel="stylesheet" href="css/cadastro.css">
    <link rel="shortcut icon" href="imgs/favicon.ico" type="image/x-icon">
</head>

<body>
        
    <div class="cadastro-container">
        <div class="cadastro-left">
            <div class="logo">
                <span class="logo-icon">
                    <img src="imgs/spinner.svg" alt="">
                </span>
                <a href="index2.php"><span class="logo-name">Carbone</span></a>
            </div>
            <div class="frase">
                <p>A vida sobre duas rodas começa aqui – simples, leve e conectada.</p>
            </div>
        </div>
        <div class="cadastro-right">
            <div class="cadastro-header">
                <a href="login.php"><span class="login-link">Login</span></a>
            </div>
            <div class="cadastro-form">
                <h1>Crie sua conta</h1>
                <p class="cadastro-subtitle">Insira seus dados para criar sua conta</p>
                <div id="messageArea">
                    <?php if (!empty($message)): ?>
                        <div class="alert alert-danger" style="color: red; text-align: center;"> <?= $message ?> </div>
                    <?php endif; ?>
                </div>
                <form id="cadastroForm" method="POST">
                    <div class="form-group">
                        <input type="text" id="nome" name="nome" placeholder="Nome completo" value="<?= htmlspecialchars($formData['nome']) ?>" required>
                    </div>
                    <div class="form-group">
                        <input type="email" id="email" name="email" placeholder="nome@exemplo.com" value="<?= htmlspecialchars($formData['email']) ?>" required>
                    </div>
                    <div class="form-group">
                        <input type="password" id="password" name="password" placeholder="Senha" required>
                    </div>
                    <div class="form-group">
                        <input type="tel" id="telefone" name="telefone" placeholder="(00) 00000-0000" value="<?= htmlspecialchars($formData['telefone']) ?>" required>
                    </div>
                    <button type="submit" class="cadastro-btn" id="cadastroBtn">Cadastre-se</button>
                    <div class="separador">
                        <span>ou continue com</span>
                    </div>
                    <button type="button" class="google-btn" id="googleBtn" onclick="showDevMessage(event)">
                        <svg viewBox="0 0 24 24" fill="currentColor">
                            <path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                            <path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                            <path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/>
                            <path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
                        </svg>
                        Google
                    </button>
                    <div class="termos">
                        <p>Ao clicar em continuar, você concorda com nossos <a href="#">Termos de Serviço</a> e <a href="#">Política de Privacidade</a>.</p>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal de desenvolvimento -->
    <div class="dev-message-overlay" id="devMessageOverlay" onclick="closeDevMessage()"></div>
    <div class="dev-message" id="devMessage">
        <div class="dev-message-header">
            <h3>Em Desenvolvimento</h3>
            <button class="dev-message-close" onclick="closeDevMessage()">&times;</button>
        </div>
        <div class="dev-message-content">
            <p>Esta funcionalidade está em desenvolvimento e estará disponível em breve.</p>
            <button class="dev-message-button" onclick="closeDevMessage()">Entendi</button>
        </div>
    </div>

    <script src="js/phoneMask.js"></script>
    <script>
        // Inicializar máscara de telefone
        document.addEventListener('DOMContentLoaded', function() {
            initPhoneMask('telefone');
        });

        function showDevMessage(event) {
            event.preventDefault();
            const message = document.getElementById('devMessage');
            const overlay = document.getElementById('devMessageOverlay');
            
            message.classList.add('show');
            overlay.classList.add('show');
        }

        function closeDevMessage() {
            const message = document.getElementById('devMessage');
            const overlay = document.getElementById('devMessageOverlay');
            
            message.classList.remove('show');
            overlay.classList.remove('show');
        }

        // Fechar com ESC
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                closeDevMessage();
            }
        });
    </script>

</body>

</html>