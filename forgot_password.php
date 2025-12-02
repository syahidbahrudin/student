<?php
require_once __DIR__ . '/config.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username  = trim($_POST['username'] ?? '');
    $password  = $_POST['password'] ?? '';
    $confirm   = $_POST['confirm_password'] ?? '';

    if ($username === '' || $password === '' || $confirm === '') {
        $error = 'Please fill in all fields.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        // Strong password policy: min 8 chars, upper, lower, digit, symbol.
        $hasLength  = strlen($password) >= 8;
        $hasUpper   = preg_match('/[A-Z]/', $password);
        $hasLower   = preg_match('/[a-z]/', $password);
        $hasDigit   = preg_match('/[0-9]/', $password);
        $hasSymbol  = preg_match('/[^a-zA-Z0-9]/', $password);

        if (!($hasLength && $hasUpper && $hasLower && $hasDigit && $hasSymbol)) {
            $error = 'Password must be at least 8 characters and include uppercase, lowercase, number, and symbol.';
        }
    }

    if ($error === '') {
        // Check user exists.
        $check = $conn->prepare('SELECT id FROM students WHERE username = ?');
        if ($check) {
            $check->bind_param('s', $username);
            $check->execute();
            $check->bind_result($userId);
            if ($check->fetch()) {
                $check->close();

                $newHash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare('UPDATE students SET password_hash = ? WHERE id = ?');
                if ($stmt) {
                    $stmt->bind_param('si', $newHash, $userId);
                    if ($stmt->execute()) {
                        $success = 'Password reset successfully. You can now log in with your new password.';
                    } else {
                        $error = 'Could not update password. Please try again.';
                    }
                    $stmt->close();
                } else {
                    $error = 'Error resetting password. Please try again.';
                }
            } else {
                $error = 'No account found with that username.';
                $check->close();
            }
        } else {
            $error = 'Error resetting password. Please try again.';
        }
    }
}

include __DIR__ . '/header.php';
?>

<h2>Forgot Password</h2>
<p>Reset your password for either a student or admin account.</p>

<?php if ($success): ?>
    <div class="success"><?php echo e($success); ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="error"><?php echo e($error); ?></div>
<?php endif; ?>

<form method="post" action="forgot_password.php" class="auth-form">
    <label for="username">Username</label>
    <input type="text" id="username" name="username" required value="<?php echo e($_POST['username'] ?? ''); ?>">

    <label for="password">New Password</label>
    <input type="password" id="password" name="password" required>
    <small class="help-text">Minimum 8 characters, with uppercase, lowercase, number, and symbol.</small>

    <label for="confirm_password">Confirm New Password</label>
    <input type="password" id="confirm_password" name="confirm_password" required>

    <input type="submit" value="Reset Password">
</form>

<?php include __DIR__ . '/footer.php'; ?>



