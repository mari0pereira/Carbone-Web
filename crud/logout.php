<?php
session_start();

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

// Verificar se é uma requisição AJAX
if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
    strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
    // Resposta JSON para requisições AJAX
    header('Content-Type: application/json');
    echo json_encode(['sucesso' => true, 'mensagem' => 'Logout realizado com sucesso!']);
} else {
    // Redirecionar para a página principal
    header("Location: ../index2.php?logout=success");
}
exit;
?>
