<?php
require 'firebase.php';
session_start();

$message = '';
$formData = ['email' => ''];

// Verifica mensagem de logout
if (isset($_GET['logout']) && $_GET['logout'] === 'success') {
    $message = 'Logout realizado com sucesso!';
}

// Carrega email salvo no cookie "lembrar de mim"
if (isset($_COOKIE['remember_user']) && !$_POST) {
    $rememberedEmail = $_COOKIE['remember_user'];
    $formData['email'] = $rememberedEmail;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // API endpoint para buscar usuários (usado pelo dashboard)
    if (isset($_POST['action']) && $_POST['action'] === 'get_users') {
        header('Content-Type: application/json');
        
        try {
            $usuarios = $database->getReference('usuarios')->getValue() ?? [];
            
            // Formatar dados para o dashboard
            $usuariosFormatados = [];
            if ($usuarios) {
                foreach ($usuarios as $key => $usuario) {
                    $usuariosFormatados[] = [
                        'id' => $key,
                        'nome' => $usuario['nome'] ?? '',
                        'email' => $usuario['email'] ?? '',
                        'telefone' => $usuario['telefone'] ?? '',
                        'tipo' => $usuario['tipo'] ?? 'cliente',
                        'data_criacao' => $usuario['data_criacao'] ?? ''
                    ];
                }
            }
            
            echo json_encode([
                'sucesso' => true,
                'usuarios' => $usuariosFormatados
            ]);
            
        } catch (Exception $e) {
            echo json_encode([
                'sucesso' => false,
                'mensagem' => 'Erro ao carregar usuários: ' . $e->getMessage()
            ]);
        }
        exit;
    }
    
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);
    
    $formData['email'] = $email;

    // Validar campos
    if (!$email || !$senha) {
        $message = 'Preencha todos os campos.';
    } else {
        // Verificar credenciais
        $usuarios = $database->getReference('usuarios')->getValue() ?? [];
        $userFound = false;
        if ($usuarios) {
            foreach ($usuarios as $user) {
                if (isset($user['email']) && $user['email'] === $email) {
                    if (isset($user['senha']) && password_verify($senha, $user['senha'])) {
                        $userFound = true;
                        
                        // Gerenciar cookie "lembrar de mim"
                        if ($remember) {
                            setcookie('remember_user', $email, time() + (30 * 24 * 60 * 60), '/');
                        } else {
                            if (isset($_COOKIE['remember_user'])) {
                                setcookie('remember_user', '', time() - 3600, '/');
                            }
                        }
                        
                        // Configurar sessão
                        $_SESSION['usuario'] = $user['nome'] ?? '';
                        $_SESSION['user'] = $user['nome'] ?? '';
                        $_SESSION['email'] = $email;
                        
                        // Buscar ID do usuário
                        $userId = null;
                        foreach ($usuarios as $key => $usuario) {
                            if (isset($usuario['email']) && $usuario['email'] === $email) {
                                $userId = $key;
                                break;
                            }
                        }
                        $_SESSION['user_id'] = $userId;
                        
                        // Verificar tipo do usuário no banco
                        if (isset($user['tipo']) && $user['tipo'] === 'administrador') {
                            $_SESSION['role'] = 'administrador';
                            $_SESSION['admin'] = true;
                        } elseif (isset($user['tipo']) && $user['tipo'] === 'moderador') {
                            $_SESSION['role'] = 'moderador';
                            $_SESSION['admin'] = true;
                        } else {
                            $_SESSION['role'] = 'cliente';
                            $_SESSION['admin'] = false;
                        }
                        
                        // Após login, ir para a home do site
                        header('Location: index2.php');
                        exit;
                    }
                }
            }
        }
        if (!$userFound) {
            $message = 'Email ou senha inválidos.';
        }
    }
}

// Verificar se é uma solicitação de logout
if (isset($_POST['action']) && $_POST['action'] === 'logout') {
    // Limpar todas as variáveis de sessão
    $_SESSION = array();
    
    // Destruir o cookie de sessão se existir
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    // Destruir a sessão
    session_destroy();
    
    // Retornar resposta JSON
    header('Content-Type: application/json');
    echo json_encode(['sucesso' => true, 'mensagem' => 'Logout realizado com sucesso']);
    exit;
}
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Carbone | Login</title>
    <link rel="stylesheet" href="css/login.css">
    <link rel="shortcut icon" href="imgs/favicon.ico" type="image/x-icon">
</head>

<body>

    <div class="login-container">
        <div class="login-left">
            <div class="logo">
                <span class="logo-icon">
                    <img src="imgs/spinner.svg" alt="">
                </span>
                <a href="index2.php"><span class="logo-name">Carbone</span></a>
            </div>
            <div class="frase">
                <p> "A vida é como andar de bicicleta. Para manter o equilíbrio, você precisa continuar em movimento." – Albert Einstein </p>
            </div>
        </div>
        <div class="login-right">
            <div class="login-header">
                <a href="cadastro.php" class="signup-link">Criar conta</a>
            </div>
            <div class="login-form">
                <h1>Acesse sua conta</h1>
                <p class="login-subtitle">Insira seus dados para acessar sua conta</p>
                <div id="messageArea">
                    <?php if (!empty($message)): ?>
                        <?php if (isset($_GET['logout']) && $_GET['logout'] === 'success'): ?>
                            <div class="alert alert-success" style="color: green; text-align: center; background-color:rgb(232, 42, 42); border: 1px solid #c3e6cb; padding: 10px; border-radius: 4px; margin-bottom: 15px;"> <?= $message ?> </div>
                        <?php else: ?>
                            <div class="alert alert-danger" style="color: red; text-align: center;"> <?= $message ?> </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
                <form id="loginForm" method="POST">
                    <div class="form-group">
                        <input type="email" id="email" name="email" placeholder="nome@exemplo.com" value="<?= htmlspecialchars($formData['email']) ?>" required>
                    </div>
                    <div class="form-group">
                        <input type="password" id="password" name="password" placeholder="Senha" required>
                    </div>
                    <div class="form-options">
                        <label class="remember-me">
                            <input type="checkbox" id="remember" name="remember" <?= isset($_COOKIE['remember_user']) ? 'checked' : '' ?>>
                            <span class="checkmark"></span>
                            Lembrar de mim
                        </label>
                        <a href="#" class="forgot-password" onclick="showDevMessage(event)">Esqueceu a senha?</a>
                    </div>
                    <button type="submit" class="login-btn" id="loginBtn">Entrar</button>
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
                    <div class="signup-cadastro">
                        <p>Não tem uma conta? <a href="cadastro.php">Criar conta</a></p>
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

    <script>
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