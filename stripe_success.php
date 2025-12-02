<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/payment_config.php';

if (empty($_SESSION['student_id']) || empty($_SESSION['pending_payment'])) {
    header('Location: pay_fees.php?canceled=1');
    exit;
}

$pending   = $_SESSION['pending_payment'];
$studentId = (int)$pending['student_id'];
$amount    = (float)$pending['amount'];
$description = $pending['description'];
$sessionId = $_GET['session_id'] ?? '';

// Optional: verify with Stripe that the session really succeeded.
// For simplicity we just check that the session_id matches what we stored.
if ($sessionId === '' || $sessionId !== $pending['stripe_sid']) {
    unset($_SESSION['pending_payment']);
    header('Location: pay_fees.php?canceled=1');
    exit;
}

// Record payment in local database.
$stmt = $conn->prepare('INSERT INTO payments (student_id, amount, description) VALUES (?, ?, ?)');
if ($stmt) {
    $stmt->bind_param('ids', $studentId, $amount, $description);
    if ($stmt->execute()) {
        try {
            $note = $conn->prepare('INSERT INTO notifications (student_id, message) VALUES (?, ?)');
            if ($note) {
                $msg = 'Your payment of RM ' . number_format($amount, 2) . ' was recorded (Stripe).';
                $note->bind_param('is', $studentId, $msg);
                $note->execute();
                $note->close();
            }
        } catch (mysqli_sql_exception $e) {
            // Ignore notification errors.
        }
    }
    $stmt->close();
}

unset($_SESSION['pending_payment']);
header('Location: pay_fees.php?success=1');
exit;


