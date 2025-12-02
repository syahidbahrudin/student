<?php
require_once __DIR__ . '/config.php';

if (empty($_SESSION['student_id'])) {
    header('Location: index.php');
    exit;
}

$studentId = (int)$_SESSION['student_id'];
$message = '';
$error = '';

// Handle course registration / dropping.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $courseId = isset($_POST['course_id']) ? (int)$_POST['course_id'] : 0;
    $action = $_POST['action'] ?? '';

    if ($courseId <= 0 || ($action !== 'register' && $action !== 'drop')) {
        $error = 'Invalid request.';
    } else {
        if ($action === 'register') {
            $stmt = $conn->prepare('INSERT IGNORE INTO registrations (student_id, course_id) VALUES (?, ?)');
            if ($stmt) {
                $stmt->bind_param('ii', $studentId, $courseId);
                if ($stmt->execute()) {
                    $message = 'Course registered successfully.';
                    // FR7: notification for registration (ignore if notifications table missing).
                    try {
                        $note = $conn->prepare('INSERT INTO notifications (student_id, message) VALUES (?, ?)');
                        if ($note) {
                            $msg = 'You registered for a new course.';
                            $note->bind_param('is', $studentId, $msg);
                            $note->execute();
                            $note->close();
                        }
                    } catch (mysqli_sql_exception $e) {
                        // Safe to ignore in minimal demo.
                    }
                } else {
                    $error = 'Unable to register for course.';
                }
                $stmt->close();
            }
        } elseif ($action === 'drop') {
            $stmt = $conn->prepare('DELETE FROM registrations WHERE student_id = ? AND course_id = ?');
            if ($stmt) {
                $stmt->bind_param('ii', $studentId, $courseId);
                if ($stmt->execute()) {
                    $message = 'Course dropped successfully.';
                    try {
                        $note = $conn->prepare('INSERT INTO notifications (student_id, message) VALUES (?, ?)');
                        if ($note) {
                            $msg = 'You dropped a course.';
                            $note->bind_param('is', $studentId, $msg);
                            $note->execute();
                            $note->close();
                        }
                    } catch (mysqli_sql_exception $e) {
                        // Safe to ignore in minimal demo.
                    }
                } else {
                    $error = 'Unable to drop course.';
                }
                $stmt->close();
            }
        }
    }
}

// Fetch all courses.
$courses = [];
$courseResult = $conn->query('SELECT id, code, title, credits FROM courses ORDER BY code');
if ($courseResult) {
    while ($row = $courseResult->fetch_assoc()) {
        $courses[] = $row;
    }
    $courseResult->free();
}

// Fetch student's existing registrations.
$registeredCourseIds = [];
$stmt = $conn->prepare('SELECT course_id FROM registrations WHERE student_id = ?');
if ($stmt) {
    $stmt->bind_param('i', $studentId);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $registeredCourseIds[] = (int)$row['course_id'];
    }
    $stmt->close();
}

include __DIR__ . '/header.php';
?>

<h2>Course Registration</h2>
<p>Select courses to register or drop.</p>

<?php if ($message): ?>
    <div class="success"><?php echo e($message); ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="error"><?php echo e($error); ?></div>
<?php endif; ?>

<?php if (empty($courses)): ?>
    <p>No courses are currently available.</p>
<?php else: ?>
    <table>
        <thead>
        <tr>
            <th>Code</th>
            <th>Title</th>
            <th>Credits</th>
            <th>Status</th>
            <th>Action</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($courses as $course): ?>
            <?php
            $cid = (int)$course['id'];
            $isRegistered = in_array($cid, $registeredCourseIds, true);
            ?>
            <tr>
                <td><?php echo e($course['code']); ?></td>
                <td><?php echo e($course['title']); ?></td>
                <td><?php echo e($course['credits']); ?></td>
                <td><?php echo $isRegistered ? 'Registered' : 'Not registered'; ?></td>
                <td>
                    <form method="post" style="display:inline;">
                        <input type="hidden" name="course_id" value="<?php echo $cid; ?>">
                        <?php if ($isRegistered): ?>
                            <input type="hidden" name="action" value="drop">
                            <input type="submit" value="Drop">
                        <?php else: ?>
                            <input type="hidden" name="action" value="register">
                            <input type="submit" value="Register">
                        <?php endif; ?>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<?php include __DIR__ . '/footer.php'; ?>


