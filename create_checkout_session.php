<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/payment_config.php';

if (empty($_SESSION['student_id'])) {
    header('Location: index.php');
    exit;
}

if (empty($stripeSecretKey)) {
    die('Stripe secret key is not configured. Please set it in payment_config.php.');
}

$studentId   = (int)$_SESSION['student_id'];
$amountInput = isset($_POST['amount']) ? (float)$_POST['amount'] : 0.0;
$description = trim($_POST['description'] ?? '');

if ($amountInput <= 0 || $description === '') {
    header('Location: pay_fees.php?canceled=1');
    exit;
}

// Stripe expects amount in the smallest currency unit (cents).
$amountCents = (int)round($amountInput * 100);

$successUrl = 'http://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . '/stripe_success.php?session_id={CHECKOUT_SESSION_ID}';
$cancelUrl  = 'http://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . '/pay_fees.php?canceled=1';

$data = [
    'success_url' => $successUrl,
    'cancel_url'  => $cancelUrl,
    'mode'        => 'payment',
    'line_items[0][price_data][currency]'                 => 'myr',
    'line_items[0][price_data][product_data][name]'       => $description,
    'line_items[0][price_data][unit_amount]'              => $amountCents,
    'line_items[0][quantity]'                             => 1,
];

$ch = curl_init('https://api.stripe.com/v1/checkout/sessions');
curl_setopt_array($ch, [
    CURLOPT_HTTPAUTH       => CURLAUTH_BASIC,
    CURLOPT_USERPWD        => $stripeSecretKey . ':',
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => http_build_query($data),
    CURLOPT_RETURNTRANSFER => true,
]);

$response = curl_exec($ch);
if ($response === false) {
    curl_close($ch);
    header('Location: pay_fees.php?canceled=1');
    exit;
}
curl_close($ch);

$session = json_decode($response, true);
if (empty($session['id']) || empty($session['url'])) {
    header('Location: pay_fees.php?canceled=1');
    exit;
}

// Store basic pending payment info so we can record it after success callback.
$_SESSION['pending_payment'] = [
    'student_id'  => $studentId,
    'amount'      => $amountInput,
    'description' => $description,
    'stripe_sid'  => $session['id'],
];

header('Location: ' . $session['url']);
exit;


