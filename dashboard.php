<?php
require_once __DIR__ . '/config.php';

if (empty($_SESSION['student_id'])) {
    header('Location: index.php');
    exit;
}

$studentId = (int)$_SESSION['student_id'];

// FR7: fetch latest notifications for this student.
$notifications = [];
try {
    $stmt = $conn->prepare('SELECT id, message, created_at, is_read FROM notifications WHERE student_id = ? ORDER BY created_at DESC LIMIT 5');
    if ($stmt) {
        $stmt->bind_param('i', $studentId);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            $notifications[] = $row;
        }
        $stmt->close();
    }
} catch (mysqli_sql_exception $e) {
    // If notifications table does not exist (older DB), just skip showing notifications.
    $notifications = [];
}

include __DIR__ . '/header.php';
?>

<h2>Welcome, <?php echo e($_SESSION['student_name'] ?? 'Student'); ?>!</h2>
<p>This is your main dashboard. Use the options below to manage your studies.</p>

<?php if (!empty($notifications)): ?>
    <section class="card">
        <h3>Recent Notifications</h3>
        <ul class="notifications">
            <?php foreach ($notifications as $n): ?>
                <li>
                    <span class="message"><?php echo e($n['message']); ?></span>
                    <span class="time"><?php echo e($n['created_at']); ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
<?php endif; ?>

<div class="card-list">
    <div class="card">
        <h3>Register for Courses</h3>
        <p>Browse available courses and register or drop your selections.</p>
        <a href="register_courses.php">Go to Course Registration</a>
    </div>
    <div class="card">
        <h3>View Grades &amp; Transcript</h3>
        <p>See your grades for completed courses.</p>
        <a href="view_grades.php">View Grades</a>
    </div>
    <div class="card">
        <h3>Pay Fees</h3>
        <p>Make a fake online payment and view your payment history.</p>
        <a href="pay_fees.php">Make a Payment</a>
    </div>
</div>

<?php include __DIR__ . '/footer.php'; ?>


