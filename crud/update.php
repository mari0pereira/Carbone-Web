<?php

require '../firebase.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    // ATUALIZAÇÃO DE ESPECIFICAÇÕES DA BICICLETA
    if (isset($_GET['action']) && $_GET['action'] === 'update_specs') {
    // Verificar permissão de admin
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'administrador') {
        echo json_encode(['sucesso' => false, 'mensagem' => 'Sem permissão de administrador.']);
        exit;
    }
    
    $bike_id = $_POST['bike_id'] ?? '';
    
    if (!$bike_id) {
        echo json_encode(['sucesso' => false, 'mensagem' => 'ID da bicicleta não fornecido.']);
        exit;
    }
    
    try {
        // Buscar dados atuais da bicicleta
        $bikeRef = $database->getReference("bicicletas/$bike_id");
        $bikeAtual = $bikeRef->getValue();
        
        if (!$bikeAtual) {
            echo json_encode(['sucesso' => false, 'mensagem' => 'Bicicleta não encontrada.']);
            exit;
        }
        
        // Decodificar dados JSON enviados pelo formulário
        $cores = json_decode($_POST['cor'] ?? '[]', true);
        $tamanhos = json_decode($_POST['tamanho'] ?? '[]', true);
        $especificacoes = json_decode($_POST['especificacoes'] ?? '[]', true);
        $geometria_imagem = trim($_POST['geometria_imagem'] ?? '');
        $maisImagens = json_decode($_POST['maisImagens'] ?? '[]', true);
        
        // Validar e limitar a 5 imagens
        if (!is_array($maisImagens)) {
            $maisImagens = [];
        }
        $maisImagens = array_slice(array_filter($maisImagens, function($url) {
            return !empty(trim($url));
        }), 0, 5);
        
        $dadosAtualizar = [
            // Preservar dados básicos existentes
            'nome' => $bikeAtual['nome'] ?? '',
            'preco' => $bikeAtual['preco'] ?? '',
            'descricao' => $bikeAtual['descricao'] ?? '',
            'categoria' => $bikeAtual['categoria'] ?? 'MTB',
            'imagem' => $bikeAtual['imagem'] ?? '',
            'status' => $bikeAtual['status'] ?? 'atualizado',
            'data_criacao' => $bikeAtual['data_criacao'] ?? date('Y-m-d H:i:s'),
            'data_atualizacao' => date('Y-m-d H:i:s'),
            
            // Atualizar especificações
            'cor' => !empty($cores) ? array_values($cores) : [],
            'tamanho' => !empty($tamanhos) ? array_values($tamanhos) : [],
            'especificacoes' => (function($especificacoes){
                if (empty($especificacoes)) return [];
                // Converter array para mapa se necessário
                if (isset($especificacoes[0]) && is_array($especificacoes[0]) && isset($especificacoes[0]['id'])) {
                    $map = [];
                    foreach ($especificacoes as $spec) {
                        if (!empty($spec['id'])) {
                            $map[$spec['id']] = $spec['value'] ?? '';
                        }
                    }
                    return $map;
                }
                return is_array($especificacoes) ? $especificacoes : [];
            })($especificacoes),
            'geometria_imagem' => $geometria_imagem,
            
            // Salvar maisImagens
            'maisImagens' => array_values($maisImagens)
        ];
        
        // Preservar posição se existir
        if (isset($bikeAtual['posicao'])) {
            $dadosAtualizar['posicao'] = $bikeAtual['posicao'];
        }
        
        // SALVAR NO FIREBASE 
        $bikeRef->set($dadosAtualizar);
        
        echo json_encode([
            'sucesso' => true, 
            'mensagem' => 'Especificações atualizadas em TODAS as páginas!',
            'bike_id' => $bike_id,
            'maisImagens_salvas' => count($maisImagens)
        ]);
        exit;
        
    } catch (Exception $e) {
        echo json_encode(['sucesso' => false, 'mensagem' => 'Erro ao atualizar especificações: ' . $e->getMessage()]);
        exit;
    }
}
    
    $isAdminUpdate = isset($_GET['id']);
    
    if ($isAdminUpdate) {
        // UPDATE VIA DASHBOARD/MODAIS (ADMIN)
        if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'administrador') {
            echo json_encode(['sucesso' => false, 'mensagem' => 'Sem permissão de administrador.']);
            exit;
        }
        
        $id = $_GET['id'];
        $tipo_item = $_POST['tipo_item'] ?? '';
                // ATUALIZAR USUÁRIO (DASHBOARD)
        if ($tipo_item === 'usuario') {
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
                    if ($uid !== $id && isset($user['email']) && $user['email'] === $email) {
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
                    if (strlen($senha) < 8) $errosSenha[] = 'A senha deve ter no mínimo 8 caracteres.';
                    
                    if ($errosSenha) {
                        echo json_encode(['sucesso' => false, 'mensagem' => implode(' ', $errosSenha)]);
                        exit;
                    }
                }
                
                // Buscar dados atuais do usuário
                $userRef = $database->getReference("usuarios/$id");
                $userAtual = $userRef->getValue();
                
                if (!$userAtual) {
                    echo json_encode(['sucesso' => false, 'mensagem' => 'Usuário não encontrado.']);
                    exit;
                }
                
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
                
                $userRef->set($dadosAtualizar);
                echo json_encode(['sucesso' => true, 'mensagem' => 'Usuário atualizado com sucesso!']);
                
            } catch (Exception $e) {
                echo json_encode(['sucesso' => false, 'mensagem' => 'Erro ao atualizar usuário: ' . $e->getMessage()]);
            }
            
        // ATUALIZAR BICICLETA
        } elseif ($tipo_item === 'bicicleta') {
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
            
            // NORMALIZAR PREÇO (R$) - Formato Brasileiro
            // Ex. aceitos: "R$ 45.999,00" - "45.999" - "45999,5" - "45999"
            // Resultado salvo: "45999.00"
            $precoStr = trim(str_replace(['R$', ' '], '', $preco));
            if (strpos($precoStr, ',') !== false && strpos($precoStr, '.') !== false) {
                $precoStr = str_replace('.', '', $precoStr);
                $precoStr = str_replace(',', '.', $precoStr);
            } else if (strpos($precoStr, ',') !== false) {
                $precoStr = str_replace(',', '.', $precoStr);
            }
            $precoStr = preg_replace('/[^0-9.]/', '', $precoStr);
            $precoLimpo = number_format((float)$precoStr, 2, '.', '');
            
            try {
                $bikeRef = $database->getReference("bicicletas/$id");
                $bikeAtual = $bikeRef->getValue();
                
                if (!$bikeAtual) {
                    echo json_encode(['sucesso' => false, 'mensagem' => 'Bicicleta não encontrada.']);
                    exit;
                }
                
                // PRESERVA ESPECIFICAÇÕES
                // Esta estrutura garante que as especificações (cores, tamanhos, etc)
                // permaneçam intactas quando os dados básicos são atualizados
                $dadosAtualizar = [
                    // Atualizar dados básicos
                    'nome' => $nome,
                    'preco' => $precoLimpo,
                    'descricao' => $descricao,
                    'categoria' => $categoria,
                    'imagem' => $imagem,
                    'status' => $status,
                    'data_criacao' => $bikeAtual['data_criacao'] ?? date('Y-m-d H:i:s'),
                    'data_atualizacao' => date('Y-m-d H:i:s')
                ];
                
                // Adicionar posição se fornecida
                if ($posicao !== null && $posicao !== '') {
                    $dadosAtualizar['posicao'] = (int)$posicao;
                } elseif (isset($bikeAtual['posicao'])) {
                    $dadosAtualizar['posicao'] = $bikeAtual['posicao'];
                }
                
                // PRESERVAR ESPECIFICAÇÕES EXISTENTES
                if (isset($bikeAtual['cor'])) {
                    $dadosAtualizar['cor'] = $bikeAtual['cor'];
                }
                if (isset($bikeAtual['tamanho'])) {
                    $dadosAtualizar['tamanho'] = $bikeAtual['tamanho'];
                }
                if (isset($bikeAtual['especificacoes'])) {
                    $dadosAtualizar['especificacoes'] = $bikeAtual['especificacoes'];
                }
                if (isset($bikeAtual['geometria_imagem'])) {
                    $dadosAtualizar['geometria_imagem'] = $bikeAtual['geometria_imagem'];
                }
                
                // SALVAR NO FIREBASE - Usando set() para garantir que a estrutura seja consistente
                // em TODAS as páginas (index2, mtb, gravel, specs, dashboard)
                $bikeRef->set($dadosAtualizar);
                
                echo json_encode([
                    'sucesso' => true, 
                    'mensagem' => 'Bicicleta atualizada em TODAS as páginas!',
                    'bike_id' => $id
                ]);
                
            } catch (Exception $e) {
                echo json_encode(['sucesso' => false, 'mensagem' => 'Erro ao atualizar bicicleta: ' . $e->getMessage()]);
            }
            
        // ATUALIZAR STATUS DE REEMBOLSO====
        } elseif ($tipo_item === 'reembolso') {
            if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'administrador') {
                echo json_encode(['sucesso' => false, 'mensagem' => 'Sem permissão de administrador.']);
                exit;
            }
            
            $status = trim($_POST['status'] ?? '');
            
            if (!$status || !in_array($status, ['processando', 'concluido'])) {
                echo json_encode(['sucesso' => false, 'mensagem' => 'Status inválido.']);
                exit;
            }
            
            try {
                $reembolsoRef = $database->getReference("reembolsos/$id");
                $reembolsoAtual = $reembolsoRef->getValue();
                
                if (!$reembolsoAtual) {
                    echo json_encode(['sucesso' => false, 'mensagem' => 'Reembolso não encontrado.']);
                    exit;
                }
                
                $dadosAtualizar = $reembolsoAtual;
                $dadosAtualizar['status'] = $status;
                $dadosAtualizar['data_atualizacao'] = date('Y-m-d H:i:s');
                
                $reembolsoRef->set($dadosAtualizar);
                echo json_encode(['sucesso' => true, 'mensagem' => 'Status do reembolso atualizado com sucesso!']);
                
            } catch (Exception $e) {
                echo json_encode(['sucesso' => false, 'mensagem' => 'Erro ao atualizar reembolso: ' . $e->getMessage()]);
            }
            
        } elseif ($tipo_item === 'pedido') {
            // Atualizar status do pedido
            if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'administrador') {
                echo json_encode(['sucesso' => false, 'mensagem' => 'Sem permissão de administrador.']);
                exit;
            }
            $status = trim($_POST['status'] ?? '');
            if (!$status) {
                echo json_encode(['sucesso' => false, 'mensagem' => 'Status inválido.']);
                exit;
            }
            try {
                $pedidoRef = $database->getReference("pedidos/$id");
                $pedidoAtual = $pedidoRef->getValue();
                if (!$pedidoAtual) {
                    echo json_encode(['sucesso' => false, 'mensagem' => 'Pedido não encontrado.']);
                    exit;
                }
                $pedidoAtual['status'] = $status;
                $pedidoAtual['data_atualizacao'] = date('Y-m-d H:i:s');
                $pedidoRef->set($pedidoAtual);
                echo json_encode(['sucesso' => true, 'mensagem' => 'Status do pedido atualizado com sucesso!']);
            } catch (Exception $e) {
                echo json_encode(['sucesso' => false, 'mensagem' => 'Erro ao atualizar pedido: ' . $e->getMessage()]);
            }
        } else {
            echo json_encode(['sucesso' => false, 'mensagem' => 'Tipo de item inválido.']);
        }
        
    } else {
        // UPDATE DO PERFIL DO USUÁRIO LOGADO
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['sucesso' => false, 'mensagem' => 'Usuário não logado.']);
            exit;
        }
        
        $userId = $_SESSION['user_id'];
        $tipo_update = $_POST['tipo_update'] ?? 'perfil';
        
        // ATUALIZAR DADOS DO PERFIL
        if ($tipo_update === 'perfil') {
            $nome = trim($_POST['nome'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $telefone = trim($_POST['telefone'] ?? '');
            $senha = $_POST['senha'] ?? '';
            
            if (!$nome || !$email || !$telefone) {
                echo json_encode(['sucesso' => false, 'mensagem' => 'Preencha todos os campos obrigatórios do perfil.']);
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
                    'data_criacao' => $userAtual['data_criacao'] ?? date('Y-m-d H:i:s'),
                    'data_atualizacao' => date('Y-m-d H:i:s')
                ];
                
                // Preservar dados de endereço existentes
                if (isset($userAtual['cep'])) $dadosAtualizar['cep'] = $userAtual['cep'];
                if (isset($userAtual['rua'])) $dadosAtualizar['rua'] = $userAtual['rua'];
                if (isset($userAtual['numero'])) $dadosAtualizar['numero'] = $userAtual['numero'];
                if (isset($userAtual['complemento'])) $dadosAtualizar['complemento'] = $userAtual['complemento'];
                if (isset($userAtual['bairro'])) $dadosAtualizar['bairro'] = $userAtual['bairro'];
                if (isset($userAtual['cidade'])) $dadosAtualizar['cidade'] = $userAtual['cidade'];
                if (isset($userAtual['estado'])) $dadosAtualizar['estado'] = $userAtual['estado'];
                if (isset($userAtual['tipo'])) $dadosAtualizar['tipo'] = $userAtual['tipo'];
                
                // Atualizar senha apenas se fornecida
                if (!empty($senha)) {
                    $dadosAtualizar['senha'] = password_hash($senha, PASSWORD_DEFAULT);
                } else {
                    $dadosAtualizar['senha'] = $userAtual['senha'] ?? '';
                }
                
                $userRef->set($dadosAtualizar);
                echo json_encode(['sucesso' => true, 'mensagem' => 'Perfil atualizado com sucesso!']);
                
            } catch (Exception $e) {
                echo json_encode(['sucesso' => false, 'mensagem' => 'Erro ao atualizar perfil: ' . $e->getMessage()]);
            }
            
            // ATUALIZAR ENDEREÇO
        } elseif ($tipo_update === 'endereco') {
            $cep = trim($_POST['cep'] ?? '');
            $rua = trim($_POST['rua'] ?? '');
            $numero = trim($_POST['numero'] ?? '');
            $complemento = trim($_POST['complemento'] ?? '');
            $bairro = trim($_POST['bairro'] ?? '');
            $cidade = trim($_POST['cidade'] ?? '');
            $estado = trim($_POST['estado'] ?? '');
            
            if (!$cep || !$rua || !$numero || !$bairro || !$cidade || !$estado) {
                echo json_encode(['sucesso' => false, 'mensagem' => 'Preencha todos os campos obrigatórios do endereço.']);
                exit;
            }
            
            try {
                // Buscar dados atuais do usuário
                $userRef = $database->getReference("usuarios/$userId");
                $userAtual = $userRef->getValue();
                
                $dadosAtualizar = $userAtual;
                $dadosAtualizar['cep'] = $cep;
                $dadosAtualizar['rua'] = $rua;
                $dadosAtualizar['numero'] = $numero;
                $dadosAtualizar['complemento'] = $complemento;
                $dadosAtualizar['bairro'] = $bairro;
                $dadosAtualizar['cidade'] = $cidade;
                $dadosAtualizar['estado'] = $estado;
                $dadosAtualizar['data_atualizacao'] = date('Y-m-d H:i:s');
                
                $userRef->set($dadosAtualizar);
                echo json_encode(['sucesso' => true, 'mensagem' => 'Endereço atualizado com sucesso!']);
                
            } catch (Exception $e) {
                echo json_encode(['sucesso' => false, 'mensagem' => 'Erro ao atualizar endereço: ' . $e->getMessage()]);
            }
        }
    }
    
} else {
    header('Content-Type: application/json');
    echo json_encode(['sucesso' => false, 'mensagem' => 'Método não permitido.']);
}
?>