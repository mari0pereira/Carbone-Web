<?php
require '../firebase.php';
session_start();

// Verificar se o usuário está logado
if (!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['sucesso' => false, 'mensagem' => 'Usuário não logado.']);
    exit;
}

$userId = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Retornar dados do usuário para edição
    try {
        $userRef = $database->getReference("usuarios/$userId");
        $userData = $userRef->getValue();
        
        if (!$userData) {
            header('Content-Type: application/json');
            echo json_encode(['sucesso' => false, 'mensagem' => 'Usuário não encontrado.']);
            exit;
        }
        
        // Remover a senha dos dados retornados por segurança
        unset($userData['senha']);
        
        header('Content-Type: application/json');
        echo json_encode(['sucesso' => true, 'dados' => $userData]);
        
    } catch (Exception $e) {
        header('Content-Type: application/json');
        echo json_encode(['sucesso' => false, 'mensagem' => 'Erro ao buscar dados do usuário: ' . $e->getMessage()]);
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Processar edição dos dados do usuário
    header('Content-Type: application/json');
    
    $nome = trim($_POST['nome'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $telefone = trim($_POST['telefone'] ?? '');
    $senha = $_POST['senha'] ?? '';
    $tipo = $_POST['tipo'] ?? 'cliente';
    
    // Campos de endereço
    $cep = trim($_POST['cep'] ?? '');
    $rua = trim($_POST['rua'] ?? '');
    $numero = trim($_POST['numero'] ?? '');
    $complemento = trim($_POST['complemento'] ?? '');
    $bairro = trim($_POST['bairro'] ?? '');
    $cidade = trim($_POST['cidade'] ?? '');
    $estado = trim($_POST['estado'] ?? '');
    
    if (!$nome || !$email || !$telefone) {
        echo json_encode(['sucesso' => false, 'mensagem' => 'Preencha todos os campos obrigatórios.']);
        exit;
    }
    
    try {
        // Verificar se o email já existe em outro usuário
        $usuarios = $database->getReference('usuarios')->getValue() ?? [];
        $emailExists = false;
        foreach ($usuarios as $uid => $user) {
            if ($uid !== $userId && isset($user['email']) && $user['email'] === $email) {
                $emailExists = true;
                break;
            }
        }
        
        if ($emailExists) {
            echo json_encode(['sucesso' => false, 'mensagem' => 'Este email já está cadastrado.']);
            exit;
        }
        
        // Validar senha se fornecida
        if (!empty($senha)) {
            $errosSenha = [];
            if (!preg_match('/[A-Z]/', $senha)) $errosSenha[] = 'A senha deve conter ao menos uma letra maiúscula.';
            if (!preg_match('/[0-9]/', $senha)) $errosSenha[] = 'A senha deve conter ao menos um número.';
            if (!preg_match('/[!@#$%^&*()_+\-=\[\]{};:\'"\\|,.<>\/?]/', $senha)) $errosSenha[] = 'A senha deve conter ao menos um caractere especial.';
            
            if ($errosSenha) {
                echo json_encode(['sucesso' => false, 'mensagem' => implode(' ', $errosSenha)]);
                exit;
            }
        }
        
        // Buscar dados atuais do usuário
        $userRef = $database->getReference("usuarios/$userId");
        $userAtual = $userRef->getValue();
        
        $dadosAtualizar = [
            'nome' => $nome,
            'email' => $email,
            'telefone' => $telefone,
            'tipo' => $tipo,
            'cep' => $cep,
            'rua' => $rua,
            'numero' => $numero,
            'complemento' => $complemento,
            'bairro' => $bairro,
            'cidade' => $cidade,
            'estado' => $estado,
            'data_criacao' => $userAtual['data_criacao'] ?? date('Y-m-d H:i:s'),
            'data_atualizacao' => date('Y-m-d H:i:s')
        ];
        
        // Atualizar senha apenas se fornecida
        if (!empty($senha)) {
            $dadosAtualizar['senha'] = password_hash($senha, PASSWORD_DEFAULT);
        } else {
            $dadosAtualizar['senha'] = $userAtual['senha'] ?? '';
        }
        
        $userRef->update($dadosAtualizar);
        echo json_encode(['sucesso' => true, 'mensagem' => 'Dados atualizados com sucesso!']);
        
    } catch (Exception $e) {
        echo json_encode(['sucesso' => false, 'mensagem' => 'Erro ao atualizar dados: ' . $e->getMessage()]);
    }
} else {
    header('Content-Type: application/json');
    echo json_encode(['sucesso' => false, 'mensagem' => 'Método não permitido.']);
}
?>