<?php
session_start();
// Include configuration file
require_once 'config.php';
// Include Stripe PHP library 
require_once 'stripe-php/init.php';
// Set API key
\Stripe\Stripe::setApiKey(STRIPE_API_KEY);

$response = array(
    'status' => 0,
    'error' => array(
        'message' => 'Requisição inválida!'   
    )
);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
	$input = file_get_contents('php://input');
	$request = json_decode($input);	
}

if (json_last_error() !== JSON_ERROR_NONE) {
	http_response_code(400);
	echo json_encode($response);
	exit;
}

// Verificar se o usuário está logado
if (!isset($_SESSION['user_id'])) {
    $response['error']['message'] = 'Usuário não logado!';
    echo json_encode($response);
    exit;
}

$clienteId = $_SESSION['user_id'];
$total = $request->total ?? 0;
$carrinho = $request->carrinho ?? [];

// Convert product price to cent 
$stripeAmount = round($total * 100, 2); 

if(!empty($request->checkoutSession)){
    // Create new Checkout Session for the order
    try {
        // Preparar itens do carrinho para o Stripe
        $line_items = [];
        
        if (!empty($carrinho)) {
            foreach ($carrinho as $item) {
                $line_items[] = [
                    'price_data' => [
                        'product_data' => [
                            'name' => $item->name,
                            'description' => $item->description ?? '',
                            'metadata' => [
                                'bike_id' => $item->id,
                                'cliente_id' => $clienteId
                            ]
                        ],
                        'unit_amount' => round($item->price * 100, 2), // Converter para centavos
                        'currency' => 'brl',
                    ],
                    'quantity' => $item->quantity,
                ];
            }
        } else {
            // Fallback para um item único se não houver carrinho
            $line_items[] = [
                'price_data' => [
                    'product_data' => [
                        'name' => 'Compra de Bicicletas',
                        'metadata' => [
                            'cliente_id' => $clienteId
                        ]
                    ],
                    'unit_amount' => $stripeAmount,
                    'currency' => 'brl',
                ],
                'quantity' => 1,
            ];
        }
        
        $session = \Stripe\Checkout\Session::create([
            'payment_method_types' => ['card'],
            'line_items' => $line_items,
            'mode' => 'payment',
            'success_url' => STRIPE_SUCCESS_URL.'?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => STRIPE_CANCEL_URL,
            'metadata' => [
                'cliente_id' => $clienteId,
                'total' => $total,
                // Usar carrinhoMetadata ao invés de carrinho completo
                'carrinho' => json_encode($request->carrinhoMetadata ?? [])
            ],
        ]);
        
    }catch(Exception $e) { 
        $api_error = $e->getMessage(); 
    }
    
    if(empty($api_error) && $session){
        $response = array(
            'status' => 1,
            'message' => 'Criação da Sessão concluida!',
            'sessionId' => $session['id']
        );
    }else{
        $response = array(
            'status' => 0,
            'error' => array(
                'message' => 'Criação da Sessão falhou! '.$api_error   
            )
        );
    }
}

// Return response
echo json_encode($response);