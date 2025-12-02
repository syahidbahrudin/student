<?php
require_once __DIR__ . '/config.php';

if (empty($_SESSION['student_id'])) {
    header('Location: index.php');
    exit;
}

$studentId = (int)$_SESSION['student_id'];
$error = '';
$success = '';

// Load current student data.
$stmt = $conn->prepare('SELECT username, full_name FROM students WHERE id = ?');
if ($stmt) {
    $stmt->bind_param('i', $studentId);
    $stmt->execute();
    $stmt->bind_result($currentUsername, $currentFullName);
    $stmt->fetch();
    $stmt->close();
} else {
    $currentUsername = '';
    $currentFullName = '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'profile') {
        $fullName = trim($_POST['full_name'] ?? '');
        if ($fullName === '') {
            $error = 'Full name cannot be empty.';
        } else {
            $stmt = $conn->prepare('UPDATE students SET full_name = ? WHERE id = ?');
            if ($stmt) {
                $stmt->bind_param('si', $fullName, $studentId);
                if ($stmt->execute()) {
                    $success = 'Profile updated successfully.';
                    $_SESSION['student_name'] = $fullName;
                    $currentFullName = $fullName;
                } else {
                    $error = 'Could not update profile.';
                }
                $stmt->close();
            } else {
                $error = 'Could not update profile.';
            }
        }
    } elseif ($action === 'password') {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword     = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if ($newPassword === '' || $confirmPassword === '' || $currentPassword === '') {
            $error = 'Please fill in all password fields.';
        } elseif ($newPassword !== $confirmPassword) {
            $error = 'New passwords do not match.';
        } else {
            // Verify current password first.
            $stmt = $conn->prepare('SELECT password_hash FROM students WHERE id = ?');
            if ($stmt) {
                $stmt->bind_param('i', $studentId);
                $stmt->execute();
                $stmt->bind_result($passwordHash);
                $stmt->fetch();
                $stmt->close();

                if (!$passwordHash || !password_verify($currentPassword, $passwordHash)) {
                    $error = 'Current password is incorrect.';
                } else {
                    // SR1: strong password policy check for new password.
                    $hasLength  = strlen($newPassword) >= 8;
                    $hasUpper   = preg_match('/[A-Z]/', $newPassword);
                    $hasLower   = preg_match('/[a-z]/', $newPassword);
                    $hasDigit   = preg_match('/[0-9]/', $newPassword);
                    $hasSymbol  = preg_match('/[^a-zA-Z0-9]/', $newPassword);

                    if (!($hasLength && $hasUpper && $hasLower && $hasDigit && $hasSymbol)) {
                        $error = 'New password must be at least 8 characters and include uppercase, lowercase, number, and symbol.';
                    } else {
                        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
                        $stmt = $conn->prepare('UPDATE students SET password_hash = ? WHERE id = ?');
                        if ($stmt) {
                            $stmt->bind_param('si', $newHash, $studentId);
                            if ($stmt->execute()) {
                                $success = 'Password updated successfully.';
                            } else {
                                $error = 'Could not update password.';
                            }
                            $stmt->close();
                        } else {
                            $error = 'Could not update password.';
                        }
                    }
                }
            } else {
                $error = 'Could not update password.';
            }
        }
    }
}

include __DIR__ . '/header.php';
?>

<h2>Account Management</h2>

<?php if ($success): ?>
    <div class="success"><?php echo e($success); ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="error"><?php echo e($error); ?></div>
<?php endif; ?>

<section class="card">
    <h3>Profile</h3>
    <form method="post">
        <input type="hidden" name="action" value="profile">

        <label>Username</label>
        <input type="text" value="<?php echo e($currentUsername); ?>" disabled>

        <label for="full_name">Full Name</label>
        <input type="text" id="full_name" name="full_name" required value="<?php echo e($currentFullName); ?>">

        <input type="submit" value="Update Profile">
    </form>
</section>

<section class="card">
    <h3>Change Password</h3>
    <form method="post">
        <input type="hidden" name="action" value="password">

        <label for="current_password">Current Password</label>
        <input type="password" id="current_password" name="current_password" required>

        <label for="new_password">New Password</label>
        <input type="password" id="new_password" name="new_password" required>
        <small class="help-text">Minimum 8 characters, with uppercase, lowercase, number, and symbol.</small>

        <label for="confirm_password">Confirm New Password</label>
        <input type="password" id="confirm_password" name="confirm_password" required>

        <input type="submit" value="Update Password">
    </form>
</section>

<?php include __DIR__ . '/footer.php'; ?>



