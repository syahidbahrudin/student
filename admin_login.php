<?php
require_once __DIR__ . '/config.php';

$error = '';

// If already logged in as admin, go straight to admin dashboard.
if (!empty($_SESSION['student_id']) && !empty($_SESSION['is_admin'])) {
    header('Location: admin_dashboard.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Please enter both username and password.';
    } else {
        // Only allow accounts marked as admin.
        $stmt = $conn->prepare('SELECT id, password_hash, full_name, is_admin FROM students WHERE username = ? AND is_admin = 1');
        if ($stmt) {
            $stmt->bind_param('s', $username);
            $stmt->execute();
            $result = $stmt->get_result();
            $user = $result->fetch_assoc();
            $stmt->close();

            if ($user && password_verify($password, $user['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['student_id'] = (int)$user['id'];
                $_SESSION['student_name'] = $user['full_name'];
                $_SESSION['is_admin'] = 1;
                header('Location: admin_dashboard.php');
                exit;
            } else {
                $error = 'Invalid admin username or password.';
            }
        } else {
            $error = 'Login error. Please try again later.';
        }
    }
}

include __DIR__ . '/header.php';
?>

<h2>Admin Login</h2>

<?php if ($error): ?>
    <div class="error"><?php echo e($error); ?></div>
<?php endif; ?>

<form method="post" action="admin_login.php" class="auth-form">
    <label for="username">Username</label>
    <input type="text" id="username" name="username" required>

    <label for="password">Password</label>
    <input type="password" id="password" name="password" required>

    <input type="submit" value="Log In as Admin">
</form>

<p><a href="forgot_password.php">Forgot your password?</a></p>

<?php include __DIR__ . '/footer.php'; ?>