<?php
require '../firebase.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    $tipo_insert = $_POST['tipo_insert'] ?? 'dados_completos';
    
    if ($tipo_insert === 'dados_completos') {
        // Inserir dados completos do usuário (nome, email, telefone, endereço)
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
        
        if (!$nome || !$email || !$telefone || !$senha) {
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
            
            if ($errosSenha) {
                echo json_encode(['sucesso' => false, 'mensagem' => implode(' ', $errosSenha)]);
                exit;
            }
            
            // Criar usuário com dados completos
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
        
    } elseif ($tipo_insert === 'endereco') {
        // REDIRECIONAR PARA UPDATE.PHP - INSERT.PHP É APENAS PARA CRIAÇÃO COMPLETA
        echo json_encode([
            'sucesso' => false, 
            'mensagem' => 'Para inserir/atualizar endereço, use update.php com tipo_update=endereco'
        ]);
    } else {
        // Verificar se é especificação de bicicleta
        $tipo_spec = $_POST['tipo_spec'] ?? '';
        $bike_id = $_POST['bike_id'] ?? '';
        
        if ($tipo_spec && $bike_id) {
            // Verificar permissão de admin
            if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'administrador') {
                echo json_encode(['sucesso' => false, 'mensagem' => 'Sem permissão de administrador.']);
                exit;
            }
            
            try {
                if ($tipo_spec === 'cor') {
                    // Adicionar cor
                    $nome = trim($_POST['nome'] ?? '');
                    $hex = trim($_POST['hex'] ?? '#000000');
                    
                    if (!$nome) {
                        echo json_encode(['sucesso' => false, 'mensagem' => 'Nome da cor é obrigatório.']);
                        exit;
                    }
                    
                    $colorData = [
                        'nome' => $nome,
                        'hex' => $hex,
                        'data_criacao' => date('Y-m-d H:i:s')
                    ];
                    
                    $colorRef = $database->getReference("bicicletas_specs/$bike_id/cores")->push($colorData);
                    echo json_encode(['sucesso' => true, 'mensagem' => 'Cor adicionada com sucesso!', 'id' => $colorRef->getKey()]);
                    
                } elseif ($tipo_spec === 'tamanho') {
                    // Adicionar tamanho
                    $nome = trim($_POST['nome'] ?? '');
                    
                    if (!$nome) {
                        echo json_encode(['sucesso' => false, 'mensagem' => 'Nome do tamanho é obrigatório.']);
                        exit;
                    }
                    
                    $sizeData = [
                        'nome' => $nome,
                        'data_criacao' => date('Y-m-d H:i:s')
                    ];
                    
                    $sizeRef = $database->getReference("bicicletas_specs/$bike_id/tamanhos")->push($sizeData);
                    echo json_encode(['sucesso' => true, 'mensagem' => 'Tamanho adicionado com sucesso!', 'id' => $sizeRef->getKey()]);
                    
                } elseif ($tipo_spec === 'especificacao') {
                    // Adicionar especificação
                    $categoria = trim($_POST['categoria'] ?? '');
                    $label = trim($_POST['label'] ?? '');
                    $value = trim($_POST['value'] ?? '');
                    
                    if (!$categoria || !$label || !$value) {
                        echo json_encode(['sucesso' => false, 'mensagem' => 'Todos os campos são obrigatórios.']);
                        exit;
                    }
                    
                    $specData = [
                        'categoria' => $categoria,
                        'label' => $label,
                        'value' => $value,
                        'data_criacao' => date('Y-m-d H:i:s')
                    ];
                    
                    $specRef = $database->getReference("bicicletas_specs/$bike_id/especificacoes")->push($specData);
                    echo json_encode(['sucesso' => true, 'mensagem' => 'Especificação adicionada com sucesso!', 'id' => $specRef->getKey()]);
                    
                } elseif ($tipo_spec === 'geometria') {
                    // Adicionar geometria
                    $imagem = trim($_POST['imagem'] ?? '');
                    
                    if (!$imagem) {
                        echo json_encode(['sucesso' => false, 'mensagem' => 'URL da imagem é obrigatória.']);
                        exit;
                    }
                    
                    $geoData = [
                        'imagem' => $imagem,
                        'data_criacao' => date('Y-m-d H:i:s')
                    ];
                    
                    $geoRef = $database->getReference("bicicletas_specs/$bike_id/geometria")->push($geoData);
                    echo json_encode(['sucesso' => true, 'mensagem' => 'Geometria adicionada com sucesso!', 'id' => $geoRef->getKey()]);
                    
                } else {
                    echo json_encode(['sucesso' => false, 'mensagem' => 'Tipo de especificação inválido.']);
                }
            } catch (Exception $e) {
                echo json_encode(['sucesso' => false, 'mensagem' => 'Erro ao adicionar especificação: ' . $e->getMessage()]);
            }
        } else {
            echo json_encode(['sucesso' => false, 'mensagem' => 'Tipo de inserção inválido.']);
        }
    }
} else {
    header('Content-Type: application/json');
    echo json_encode(['sucesso' => false, 'mensagem' => 'Método não permitido.']);
}
?>