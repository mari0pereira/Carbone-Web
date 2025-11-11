<?php
require '../firebase.php';
session_start();

header('Content-Type: application/json');

// Verificar se é administrador
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'administrador') {
    echo json_encode(['sucesso' => false, 'erro' => 'Sem permissão de administrador.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $id = $_GET['id'] ?? '';
    $tipo = $_GET['tipo'] ?? '';
    
    if (!$id || !$tipo) {
        echo json_encode(['sucesso' => false, 'erro' => 'ID ou tipo não fornecido.']);
        exit;
    }
    
    try {
        if ($tipo === 'user') {
            // Deletar usuário
            $userRef = $database->getReference("usuarios/$id");
            $userData = $userRef->getValue();
            
            if (!$userData) {
                echo json_encode(['sucesso' => false, 'erro' => 'Usuário não encontrado.']);
                exit;
            }
            
            $userRef->remove();
            echo json_encode(['sucesso' => true, 'mensagem' => 'Usuário excluído com sucesso!']);
            
        } elseif ($tipo === 'bike') {
            // Deletar bicicleta
            $bikeRef = $database->getReference("bicicletas/$id");
            $bikeData = $bikeRef->getValue();
            
            if (!$bikeData) {
                echo json_encode(['sucesso' => false, 'erro' => 'Bicicleta não encontrada.']);
                exit;
            }
            
            $bikeRef->remove();
            echo json_encode(['sucesso' => true, 'mensagem' => 'Bicicleta excluída com sucesso!']);
            
        } elseif ($tipo === 'pedido') {
            // Deletar pedido
            $pedidoRef = $database->getReference("pedidos/$id");
            $pedidoData = $pedidoRef->getValue();
            
            if (!$pedidoData) {
                echo json_encode(['sucesso' => false, 'erro' => 'Pedido não encontrado.']);
                exit;
            }
            
            $pedidoRef->remove();
            echo json_encode(['sucesso' => true, 'mensagem' => 'Pedido excluído com sucesso!']);
        } elseif ($tipo === 'reembolso') {
            // Deletar reembolso
            $reembolsoRef = $database->getReference("reembolsos/$id");
            $reembolsoData = $reembolsoRef->getValue();
            
            if (!$reembolsoData) {
                echo json_encode(['sucesso' => false, 'erro' => 'Reembolso não encontrado.']);
                exit;
            }
            
            $reembolsoRef->remove();
            echo json_encode(['sucesso' => true, 'mensagem' => 'Reembolso excluído com sucesso!']);
        } else {
            echo json_encode(['sucesso' => false, 'erro' => 'Tipo de exclusão inválido.']);
        }
        
    } catch (Exception $e) {
        echo json_encode(['sucesso' => false, 'erro' => 'Erro ao excluir: ' . $e->getMessage()]);
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Handle bike specifications deletion
    $tipo_spec = $_POST['tipo_spec'] ?? '';
    $bike_id = $_POST['bike_id'] ?? '';
    $spec_id = $_POST['spec_id'] ?? '';
    
    if (!$tipo_spec || !$bike_id || !$spec_id) {
        echo json_encode(['sucesso' => false, 'mensagem' => 'Dados incompletos.']);
        exit;
    }
    
    try {
        if ($tipo_spec === 'cor') {
            $specRef = $database->getReference("bicicletas_specs/$bike_id/cores/$spec_id");
        } elseif ($tipo_spec === 'tamanho') {
            $specRef = $database->getReference("bicicletas_specs/$bike_id/tamanhos/$spec_id");
        } elseif ($tipo_spec === 'especificacao') {
            $specRef = $database->getReference("bicicletas_specs/$bike_id/especificacoes/$spec_id");
        } elseif ($tipo_spec === 'geometria') {
            $specRef = $database->getReference("bicicletas_specs/$bike_id/geometria/$spec_id");
        } else {
            echo json_encode(['sucesso' => false, 'mensagem' => 'Tipo de especificação inválido.']);
            exit;
        }
        
        $specData = $specRef->getValue();
        if (!$specData) {
            echo json_encode(['sucesso' => false, 'mensagem' => 'Especificação não encontrada.']);
            exit;
        }
        
        $specRef->remove();
        echo json_encode(['sucesso' => true, 'mensagem' => 'Especificação removida com sucesso!']);
        
    } catch (Exception $e) {
        echo json_encode(['sucesso' => false, 'mensagem' => 'Erro ao remover: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['sucesso' => false, 'erro' => 'Método não permitido.']);
}
?>