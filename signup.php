<?php
require_once __DIR__ . '/config.php';

$error = '';
$success = '';

// If already logged in, go straight to dashboard.
if (!empty($_SESSION['student_id'])) {
    header('Location: dashboard.php');
    exit;
}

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
        // SR1: strong password policy – at least 8 chars, upper, lower, digit, symbol.
        $hasLength  = strlen($password) >= 8;
        $hasUpper   = preg_match('/[A-Z]/', $password);
        $hasLower   = preg_match('/[a-z]/', $password);
        $hasDigit   = preg_match('/[0-9]/', $password);
        $hasSymbol  = preg_match('/[^a-zA-Z0-9]/', $password);

        if (!($hasLength && $hasUpper && $hasLower && $hasDigit && $hasSymbol)) {
            $error = 'Password must be at least 8 characters and include uppercase, lowercase, number, and symbol.';
        }
    }

    // Step 2: check username uniqueness and insert if still no error.
    if ($error === '') {
        // Check if username already exists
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

    if ($error === '') {
        $hash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $conn->prepare('INSERT INTO students (username, password_hash, full_name) VALUES (?, ?, ?)');
        if ($stmt) {
            $stmt->bind_param('sss', $username, $hash, $full_name);
            if ($stmt->execute()) {
                // Auto-login new user
                $newId = $stmt->insert_id;
                session_regenerate_id(true);
                $_SESSION['student_id'] = (int)$newId;
                $_SESSION['student_name'] = $full_name;
                $stmt->close();

                header('Location: dashboard.php');
                exit;
            } else {
                $error = 'Could not create account. Please try again.';
            }
            $stmt->close();
        } else {
            $error = 'Registration error. Please try again later.';
        }
    }
}

include __DIR__ . '/header.php';
?>

<h2>Create a Student Account</h2>

<?php if ($error): ?>
    <div class="error"><?php echo e($error); ?></div>
<?php endif; ?>

<form method="post" action="signup.php" class="auth-form">
    <label for="full_name">Full Name</label>
    <input type="text" id="full_name" name="full_name" required value="<?php echo e($_POST['full_name'] ?? ''); ?>">

    <label for="username">Username</label>
    <input type="text" id="username" name="username" required value="<?php echo e($_POST['username'] ?? ''); ?>">

    <label for="password">Password</label>
    <input type="password" id="password" name="password" required>
    <small class="help-text">Minimum 8 characters, with uppercase, lowercase, number, and symbol.</small>

    <label for="confirm_password">Confirm Password</label>
    <input type="password" id="confirm_password" name="confirm_password" required>

    <input type="submit" value="Sign Up">
</form>

<p>Already have an account? <a href="index.php">Log in here</a>.</p>

<?php include __DIR__ . '/footer.php'; ?>



