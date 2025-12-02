<?php
require_once __DIR__ . '/config.php';

if (empty($_SESSION['student_id'])) {
    header('Location: index.php');
    exit;
}

$studentId = (int)$_SESSION['student_id'];
// For real payments, creation is handled by Stripe; this page just shows status.
$message = isset($_GET['success']) ? 'Your payment was processed successfully.' : '';
$error = isset($_GET['canceled']) ? 'Payment was canceled or failed. Please try again.' : '';

// Fetch previous payments for this student.
$payments = [];
$stmt = $conn->prepare('SELECT amount, description, paid_at FROM payments WHERE student_id = ? ORDER BY paid_at DESC');
if ($stmt) {
    $stmt->bind_param('i', $studentId);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $payments[] = $row;
    }
    $stmt->close();
}

include __DIR__ . '/header.php';
?>

<h2>Pay Fees</h2>
<p>This page uses a real payment gateway (Stripe test mode). Card details are handled only by Stripe; this portal stores just the payment amount and description.</p>

<?php if ($message): ?>
    <div class="success"><?php echo e($message); ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="error"><?php echo e($error); ?></div>
<?php endif; ?>

<form method="post" action="create_checkout_session.php">
    <label for="amount">Amount</label>
    <input type="number" step="0.01" min="0" id="amount" name="amount" required>

    <label for="description">Description</label>
    <input type="text" id="description" name="description" required>

    <input type="submit" value="Record Payment">
</form>

<?php if (!empty($payments)): ?>
    <h3>Previous Payments</h3>
    <table>
        <thead>
        <tr>
            <th>Date</th>
            <th>Amount</th>
            <th>Description</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($payments as $p): ?>
            <tr>
                <td><?php echo e($p['paid_at']); ?></td>
                <td><?php echo number_format((float)$p['amount'], 2); ?></td>
                <td><?php echo e($p['description']); ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php else: ?>
    <p>No payments recorded yet.</p>
<?php endif; ?>

<?php include __DIR__ . '/footer.php'; ?>


