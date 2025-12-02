<?php
require_once __DIR__ . '/config.php';

$error = '';

// If already logged in, go straight to dashboard.
if (!empty($_SESSION['student_id'])) {
    header('Location: dashboard.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Please enter both username and password.';
    } else {
        // Use prepared statement to avoid SQL injection.
        $stmt = $conn->prepare('SELECT id, password_hash, full_name, is_admin FROM students WHERE username = ?');
        if ($stmt) {
            $stmt->bind_param('s', $username);
            $stmt->execute();
            $result = $stmt->get_result();
            $user = $result->fetch_assoc();
            $stmt->close();

            if ($user && password_verify($password, $user['password_hash'])) {
                // Successful login. Regenerate session ID to reduce fixation risk.
                session_regenerate_id(true);
                $_SESSION['student_id'] = (int)$user['id'];
                $_SESSION['student_name'] = $user['full_name'];
                $_SESSION['is_admin'] = !empty($user['is_admin']) ? 1 : 0;
                header('Location: dashboard.php');
                exit;
            } else {
                $error = 'Invalid username or password.';
            }
        } else {
            $error = 'Login error. Please try again later.';
        }
    }
}

include __DIR__ . '/header.php';
?>

<h2>Student Login</h2>

<?php if ($error): ?>
    <div class="error"><?php echo e($error); ?></div>
<?php endif; ?>

<form method="post" action="index.php">
    <label for="username">Username</label>
    <input type="text" id="username" name="username" required>

    <label for="password">Password</label>
    <input type="password" id="password" name="password" required>

    <input type="submit" value="Log In">
</form>

<p><strong>Demo credentials</strong>: username <code>student1</code>, password <code>password123</code></p>
<p>New here? <a href="signup.php">Create a student account</a>.</p>
<p><a href="forgot_password.php">Forgot your password?</a></p>
<p>Admin user? <a href="admin_login.php">Log in as admin</a> or <a href="admin_signup.php">sign up as admin</a>.</p>

<?php include __DIR__ . '/footer.php'; ?>


