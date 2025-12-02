<?php
require_once __DIR__ . '/config.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username  = trim($_POST['username'] ?? '');
    $full_name = trim($_POST['full_name'] ?? '');
    $password  = $_POST['password'] ?? '';
    $confirm   = $_POST['confirm_password'] ?? '';

    // Step 1: basic validation.
    if ($username === '' || $full_name === '' || $password === '' || $confirm === '') {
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

    // Step 2: check username uniqueness.
    if ($error === '') {
        $check = $conn->prepare('SELECT id FROM students WHERE username = ?');
        if ($check) {
            $check->bind_param('s', $username);
            $check->execute();
            $check->store_result();

            if ($check->num_rows > 0) {
                $error = 'That username is already taken. Please choose another.';
            }
            $check->close();
        } else {
            $error = 'Registration error. Please try again later.';
        }
    }

    // Step 3: insert new admin if no error.
    if ($error === '') {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare('INSERT INTO students (username, password_hash, full_name, is_admin) VALUES (?, ?, ?, 1)');
        if ($stmt) {
            $stmt->bind_param('sss', $username, $hash, $full_name);
            if ($stmt->execute()) {
                $success = 'Admin account created successfully.';
            } else {
                $error = 'Could not create admin account. Please try again.';
            }
            $stmt->close();
        } else {
            $error = 'Registration error. Please try again later.';
        }
    }
}

include __DIR__ . '/header.php';
?>

<h2>Create Admin Account</h2>
<p>Use this form to create an administrator account for the portal.</p>

<?php if ($success): ?>
    <div class="success"><?php echo e($success); ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="error"><?php echo e($error); ?></div>
<?php endif; ?>

<form method="post" action="admin_signup.php" class="auth-form">
    <label for="full_name">Full Name</label>
    <input type="text" id="full_name" name="full_name" required value="<?php echo e($_POST['full_name'] ?? ''); ?>">

    <label for="username">Username</label>
    <input type="text" id="username" name="username" required value="<?php echo e($_POST['username'] ?? ''); ?>">

    <label for="password">Password</label>
    <input type="password" id="password" name="password" required>
    <small class="help-text">Minimum 8 characters, with uppercase, lowercase, number, and symbol.</small>

    <label for="confirm_password">Confirm Password</label>
    <input type="password" id="confirm_password" name="confirm_password" required>

    <input type="submit" value="Create Admin">
</form>

<?php include __DIR__ . '/footer.php'; ?>



