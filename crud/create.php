<?php
require '../firebase.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    $tipo_item = $_POST['tipo_item'] ?? '';
    
    // Verificar se é administrador APENAS se for criação via dashboard
    if (isset($_SESSION['role'])) {
        if ($_SESSION['role'] !== 'administrador') {
            echo json_encode(['sucesso' => false, 'mensagem' => 'Sem permissão de administrador.']);
            exit;
        }
    }
    
    if ($tipo_item === 'usuario') {
        // Criar usuário
        $nome = trim($_POST['nome'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $senha = $_POST['senha'] ?? '';
        $telefone = trim($_POST['telefone'] ?? '');
        $tipo = $_POST['tipo'] ?? 'cliente';
        
        // Campos de endereço
        $cep = trim($_POST['cep'] ?? '');
        $rua = trim($_POST['rua'] ?? '');
        $numero = trim($_POST['numero'] ?? '');
        $complemento = trim($_POST['complemento'] ?? '');
        $bairro = trim($_POST['bairro'] ?? '');
        $cidade = trim($_POST['cidade'] ?? '');
        $estado = trim($_POST['estado'] ?? '');
        
        if (!$nome || !$email || !$senha || !$telefone) {
            echo json_encode(['sucesso' => false, 'mensagem' => 'Preencha todos os campos obrigatórios.']);
            exit;
        }
        
        try {
            // Verificar se o email já existe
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
                echo json_encode(['sucesso' => false, 'mensagem' => 'Este email já está cadastrado.']);
                exit;
            }
            
            // Validar senha
            $errosSenha = [];
            if (!preg_match('/[A-Z]/', $senha)) $errosSenha[] = 'A senha deve conter ao menos uma letra maiúscula.';
            if (!preg_match('/[0-9]/', $senha)) $errosSenha[] = 'A senha deve conter ao menos um número.';
            if (!preg_match('/[!@#$%^&*()_+\-=\[\]{};:\'"\\|,.<>\/?]/', $senha)) $errosSenha[] = 'A senha deve conter ao menos um caractere especial.';
            if (strlen($senha) < 8) $errosSenha[] = 'A senha deve ter no mínimo 8 caracteres.';
            
            if ($errosSenha) {
                echo json_encode(['sucesso' => false, 'mensagem' => implode(' ', $errosSenha)]);
                exit;
            }
            
            // Criar usuário
            $senhaHash = password_hash($senha, PASSWORD_DEFAULT);
            $usuarioData = [
                'nome' => $nome,
                'email' => $email,
                'senha' => $senhaHash,
                'telefone' => $telefone,
                'tipo' => $tipo,
                'data_criacao' => date('Y-m-d H:i:s')
            ];
            
            // Adicionar campos de endereço se fornecidos
            if ($cep) $usuarioData['cep'] = $cep;
            if ($rua) $usuarioData['rua'] = $rua;
            if ($numero) $usuarioData['numero'] = $numero;
            if ($complemento) $usuarioData['complemento'] = $complemento;
            if ($bairro) $usuarioData['bairro'] = $bairro;
            if ($cidade) $usuarioData['cidade'] = $cidade;
            if ($estado) $usuarioData['estado'] = $estado;
            
            $usuarioRef = $database->getReference('usuarios')->push($usuarioData);
            
            echo json_encode([
                'sucesso' => true,
                'mensagem' => 'Usuário criado com sucesso!',
                'id' => $usuarioRef->getKey()
            ]);
            
        } catch (Exception $e) {
            echo json_encode(['sucesso' => false, 'mensagem' => 'Erro ao criar usuário: ' . $e->getMessage()]);
        }
        
    } elseif ($tipo_item === 'bicicleta') {
        // Criar bicicleta
        $nome = trim($_POST['nome'] ?? '');
        $preco = trim($_POST['preco'] ?? '');
        $descricao = trim($_POST['descricao'] ?? '');
        $categoria = $_POST['categoria'] ?? 'MTB';
        $imagem = trim($_POST['imagem'] ?? '');
        $status = $_POST['status'] ?? 'atualizado';
        $posicao = isset($_POST['posicao']) ? trim($_POST['posicao']) : null;
        
        if (!$nome || !$preco || !$descricao) {
            echo json_encode(['sucesso' => false, 'mensagem' => 'Preencha todos os campos obrigatórios.']);
            exit;
        }
        
        // Normalizar preço BR: remover R$ e espaços, trocar milhar/decimal
        // Exemplos: "R$ 45.999,00" -> 45999.00 | "45.999" -> 45999.00 | "45999,5" -> 45999.50
        $precoStr = trim(str_replace(['R$', ' '], '', $preco));
        // Se contém vírgula e ponto, assumir ponto como milhar e vírgula como decimal
        if (strpos($precoStr, ',') !== false && strpos($precoStr, '.') !== false) {
            $precoStr = str_replace('.', '', $precoStr);
            $precoStr = str_replace(',', '.', $precoStr);
        } else if (strpos($precoStr, ',') !== false) {
            // Apenas vírgula: tratar como decimal
            $precoStr = str_replace(',', '.', $precoStr);
        } else {
            // Apenas ponto: pode ser milhar; remover tudo que não dígito ou ponto único
            // Manter tal como está
        }
        // Remover caracteres não numéricos exceto ponto decimal
        $precoStr = preg_replace('/[^0-9.]/', '', $precoStr);
        // Garantir duas casas
        $precoLimpo = number_format((float)$precoStr, 2, '.', '');
        
        try {
            $bicicletaData = [
                'nome' => $nome,
                'preco' => $precoLimpo,
                'descricao' => $descricao,
                'categoria' => $categoria,
                'imagem' => $imagem,
                'status' => $status,
                'data_criacao' => date('Y-m-d H:i:s')
            ];
            
            // Adicionar posição se fornecida
            if ($posicao !== null && $posicao !== '') {
                $bicicletaData['posicao'] = (int)$posicao;
            }
            
            $bicicletaRef = $database->getReference('bicicletas')->push($bicicletaData);
            
            echo json_encode([
                'sucesso' => true,
                'mensagem' => 'Bicicleta criada com sucesso!',
                'id' => $bicicletaRef->getKey()
            ]);
            
        } catch (Exception $e) {
            echo json_encode(['sucesso' => false, 'mensagem' => 'Erro ao criar bicicleta: ' . $e->getMessage()]);
        }
        
    } elseif ($tipo_item === 'reembolso') {
        // Criar reembolso (cliente)
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['sucesso' => false, 'mensagem' => 'Usuário não logado.']);
            exit;
        }
        
        $clienteId = $_SESSION['user_id'];
        $pedidoId = trim($_POST['pedido_id'] ?? '');
        
        if (!$pedidoId) {
            echo json_encode(['sucesso' => false, 'mensagem' => 'ID do pedido não fornecido.']);
            exit;
        }
        
        try {
            // Buscar dados do cliente
            $userRef = $database->getReference("usuarios/$clienteId");
            $userData = $userRef->getValue();
            
            if (!$userData) {
                echo json_encode(['sucesso' => false, 'mensagem' => 'Usuário não encontrado.']);
                exit;
            }
            
            // Buscar dados do pedido
            $pedidoRef = $database->getReference("pedidos/$pedidoId");
            $pedidoData = $pedidoRef->getValue();
            
            if (!$pedidoData) {
                echo json_encode(['sucesso' => false, 'mensagem' => 'Pedido não encontrado.']);
                exit;
            }
            
            // Verificar se o pedido pertence ao cliente
            if ($pedidoData['user_id'] !== $clienteId) {
                echo json_encode(['sucesso' => false, 'mensagem' => 'Pedido não pertence a este cliente.']);
                exit;
            }
            
            // Verificar se já existe reembolso para este pedido
            $reembolsosRef = $database->getReference('reembolsos');
            $reembolsos = $reembolsosRef->getValue() ?? [];
            
            if ($reembolsos) {
                foreach ($reembolsos as $reembolso) {
                    if (isset($reembolso['pedido_id']) && $reembolso['pedido_id'] === $pedidoId) {
                        echo json_encode(['sucesso' => false, 'mensagem' => 'Já existe uma solicitação de reembolso para este pedido.']);
                        exit;
                    }
                }
            }
            
            // Preparar itens do pedido
            $itens = [];
            if (isset($pedidoData['carrinho']) && is_array($pedidoData['carrinho'])) {
                foreach ($pedidoData['carrinho'] as $item) {
                    $itens[] = [
                        'nome' => $item['name'] ?? $item['nome'] ?? '',
                        'preco' => $item['price'] ?? $item['preco'] ?? 0,
                        'descricao' => $item['description'] ?? $item['descricao'] ?? ''
                    ];
                }
            }
            
            // Criar reembolso
            $reembolsoData = [
                'cliente_id' => $clienteId,
                'cliente_email' => $userData['email'] ?? '',
                'cliente_nome' => $userData['nome'] ?? '',
                'cliente_telefone' => $userData['telefone'] ?? '',
                'pedido_id' => $pedidoId,
                'metodo_pagamento' => $pedidoData['metodo_pagamento'] ?? 'cartao_credito',
                'itens' => $itens,
                'total' => $pedidoData['total'] ?? 0,
                'status' => 'processando',
                'data_criacao' => date('Y-m-d H:i:s'),
                'data_atualizacao' => date('Y-m-d H:i:s')
            ];
            
            $reembolsoRef = $database->getReference('reembolsos')->push($reembolsoData);
            
            echo json_encode([
                'sucesso' => true,
                'mensagem' => 'Solicitação de reembolso criada com sucesso!',
                'id' => $reembolsoRef->getKey()
            ]);
            
        } catch (Exception $e) {
            echo json_encode(['sucesso' => false, 'mensagem' => 'Erro ao criar reembolso: ' . $e->getMessage()]);
        }
        
    } else {
        echo json_encode(['sucesso' => false, 'mensagem' => 'Tipo de item inválido.']);
    }
} else {
    header('Content-Type: application/json');
    echo json_encode(['sucesso' => false, 'mensagem' => 'Método não permitido.']);
}
?>