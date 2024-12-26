<?php
session_start();

// Include the configuration file 
require_once '../_base.php';

// Include the Stripe PHP library 
require_once '../lib/stripe-php/init.php';

// Set API key 
$stripe = new \Stripe\StripeClient(STRIPE_SECRET_KEY);

$response = array(
    'status' => 0,
    'error' => array(
        'message' => 'Invalid Request!'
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

if (!empty($request->createCheckoutSession)) {
    // Convert product price to cent 
    $productPrice = $_SESSION['Orders']['total'];
    $stripeAmount = round($productPrice * 100, 2);

    // Create new Checkout Session for the order 
    try {
        $checkout_session = $stripe->checkout->sessions->create([
            'line_items' => [[
                'price_data' => [
                    'product_data' => [
                        'name' => "Order Total", // Label for the order
                    ],
                    'unit_amount' => $stripeAmount, // Total in the smallest currency unit (e.g., 1000 = $10.00)
                    'currency' => "usd", // Use the appropriate currency code
                ],
                'quantity' => 1, // Represents the entire order
            ]],

            'mode' => 'payment',
            'success_url' => STRIPE_SUCCESS_URL . '?checkout_session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => STRIPE_CANCEL_URL,
        ]);
    } catch (Exception $e) {
        $api_error = $e->getMessage();
    }

    if (empty($api_error) && $checkout_session) {
        $response = array(
            'status' => 1,
            'message' => 'Checkout Session created successfully!',
            'sessionId' => $checkout_session->id
        );
    } else {
        $response = array(
            'status' => 0,
            'error' => array(
                'message' => 'Checkout Session creation failed! ' . $api_error
            )
        );
    }
}

// Return response 
echo json_encode($response);
