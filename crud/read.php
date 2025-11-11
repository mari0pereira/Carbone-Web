<?php
require '../firebase.php';
session_start();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $tipo = $_GET['tipo'] ?? '';
    
    try {
        if ($tipo === 'pedidos') {
            // Verificar se é administrador para ver todos os pedidos
            if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'administrador') {
                echo json_encode(['sucesso' => false, 'mensagem' => 'Sem permissão de administrador.']);
                exit;
            }
            
            // Buscar todos os pedidos
            $pedidosRef = $database->getReference('pedidos');
            $pedidos = $pedidosRef->getValue() ?? [];
            
            $pedidosArray = [];
            if ($pedidos) {
                foreach ($pedidos as $id => $pedido) {
                    $pedidosArray[] = [
                        'id' => $id,
                        'user_id' => $pedido['user_id'] ?? '',
                        'user_name' => $pedido['user_name'] ?? '',
                        'user_email' => $pedido['user_email'] ?? '',
                        'user_telefone' => $pedido['user_telefone'] ?? '',
                        'total' => $pedido['total'] ?? 0,
                        'carrinho' => $pedido['carrinho'] ?? [],
                        'status' => $pedido['status'] ?? '',
                        'metodo_pagamento' => $pedido['metodo_pagamento'] ?? '',
                        'session_id' => $pedido['session_id'] ?? '',
                        'stripe_payment_intent' => $pedido['stripe_payment_intent'] ?? '',
                        'data_criacao' => $pedido['data_criacao'] ?? '',
                        'endereco_entrega' => $pedido['endereco_entrega'] ?? []
                    ];
                }
            }
            
            // Ordenar por data mais recente primeiro
            usort($pedidosArray, function($a, $b) {
                return strtotime($b['data_criacao']) - strtotime($a['data_criacao']);
            });
            
            echo json_encode([
                'sucesso' => true,
                'pedidos' => $pedidosArray
            ]);
            
        } elseif ($tipo === 'reembolsos') {
            // Verificar se é administrador
            if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'administrador') {
                echo json_encode(['sucesso' => false, 'mensagem' => 'Sem permissão de administrador.']);
                exit;
            }
            
            // Buscar todos os reembolsos
            $reembolsosRef = $database->getReference('reembolsos');
            $reembolsos = $reembolsosRef->getValue() ?? [];
            
            $reembolsosArray = [];
            if ($reembolsos) {
                foreach ($reembolsos as $id => $reembolso) {
                    $reembolsosArray[] = [
                        'id' => $id,
                        'cliente_id' => $reembolso['cliente_id'] ?? '',
                        'cliente_email' => $reembolso['cliente_email'] ?? '',
                        'cliente_nome' => $reembolso['cliente_nome'] ?? '',
                        'cliente_telefone' => $reembolso['cliente_telefone'] ?? '',
                        'pedido_id' => $reembolso['pedido_id'] ?? '',
                        'metodo_pagamento' => $reembolso['metodo_pagamento'] ?? '',
                        'itens' => $reembolso['itens'] ?? [],
                        'total' => $reembolso['total'] ?? 0,
                        'status' => $reembolso['status'] ?? 'processando',
                        'data_criacao' => $reembolso['data_criacao'] ?? '',
                        'data_atualizacao' => $reembolso['data_atualizacao'] ?? ''
                    ];
                }
            }
            
            // Ordenar por data mais recente primeiro
            usort($reembolsosArray, function($a, $b) {
                return strtotime($b['data_criacao']) - strtotime($a['data_criacao']);
            });
            
            echo json_encode([
                'sucesso' => true,
                'reembolsos' => $reembolsosArray
            ]);
            
        } elseif ($tipo === 'pedidos_usuario') {
            // Buscar pedidos do usuário logado
            if (!isset($_SESSION['user_id'])) {
                echo json_encode(['sucesso' => false, 'mensagem' => 'Usuário não logado.']);
                exit;
            }
            
            $userId = $_SESSION['user_id'];
            
            // Buscar todos os pedidos do usuário
            $pedidosRef = $database->getReference('pedidos');
            $pedidos = $pedidosRef->getValue() ?? [];
            
            // Buscar todos os reembolsos
            $reembolsosRef = $database->getReference('reembolsos');
            $reembolsos = $reembolsosRef->getValue() ?? [];
            
            // Criar mapa de reembolsos por pedido_id
            $reembolsosPorPedido = [];
            if ($reembolsos) {
                foreach ($reembolsos as $reembolso) {
                    if (isset($reembolso['pedido_id']) && isset($reembolso['cliente_id']) && 
                        $reembolso['cliente_id'] === $userId) {
                        $reembolsosPorPedido[$reembolso['pedido_id']] = $reembolso['status'] ?? 'processando';
                    }
                }
            }
            
            $pedidosArray = [];
            if ($pedidos) {
                foreach ($pedidos as $id => $pedido) {
                    if (isset($pedido['user_id']) && $pedido['user_id'] === $userId) {
                        // Verificar se há reembolso concluído para este pedido
                        $statusFinal = $pedido['status'] ?? '';
                        if (isset($reembolsosPorPedido[$id]) && $reembolsosPorPedido[$id] === 'concluido') {
                            $statusFinal = 'reembolsado';
                        }
                        
                        $pedidosArray[] = [
                            'id' => $id,
                            'total' => $pedido['total'] ?? 0,
                            'carrinho' => $pedido['carrinho'] ?? [],
                            'status' => $statusFinal,
                            'metodo_pagamento' => $pedido['metodo_pagamento'] ?? '',
                            'data_criacao' => $pedido['data_criacao'] ?? '',
                            'tem_reembolso' => isset($reembolsosPorPedido[$id]),
                            'status_reembolso' => $reembolsosPorPedido[$id] ?? null
                        ];
                    }
                }
            }
            
            // Ordenar por data mais recente primeiro
            usort($pedidosArray, function($a, $b) {
                return strtotime($b['data_criacao']) - strtotime($a['data_criacao']);
            });
            
            echo json_encode([
                'sucesso' => true,
                'pedidos' => $pedidosArray
            ]);
            
        } else {
            echo json_encode(['sucesso' => false, 'mensagem' => 'Tipo inválido.']);
        }
        
    } catch (Exception $e) {
        echo json_encode(['sucesso' => false, 'mensagem' => 'Erro ao buscar dados: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['sucesso' => false, 'mensagem' => 'Método não permitido.']);
}
?>