<?php
require_once __DIR__ . '/config.php';

if (empty($_SESSION['student_id']) || empty($_SESSION['is_admin'])) {
    header('Location: index.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $code    = trim($_POST['code'] ?? '');
        $title   = trim($_POST['title'] ?? '');
        $credits = (int)($_POST['credits'] ?? 0);

        if ($code === '' || $title === '' || $credits <= 0) {
            $error = 'Please provide course code, title, and positive credits.';
        } else {
            $stmt = $conn->prepare('INSERT INTO courses (code, title, credits) VALUES (?, ?, ?)');
            if ($stmt) {
                $stmt->bind_param('ssi', $code, $title, $credits);
                if ($stmt->execute()) {
                    $success = 'Course added.';
                } else {
                    $error = 'Could not add course.';
                }
                $stmt->close();
            } else {
                $error = 'Could not add course.';
            }
        }
    } elseif ($action === 'delete') {
        $courseId = (int)($_POST['course_id'] ?? 0);
        if ($courseId <= 0) {
            $error = 'Invalid course selection.';
        } else {
            $stmt = $conn->prepare('DELETE FROM courses WHERE id = ?');
            if ($stmt) {
                $stmt->bind_param('i', $courseId);
                if ($stmt->execute()) {
                    $success = 'Course deleted.';
                } else {
                    $error = 'Could not delete course.';
                }
                $stmt->close();
            } else {
                $error = 'Could not delete course.';
            }
        }
    }
}

// Fetch all courses.
$courses = [];
$res = $conn->query('SELECT id, code, title, credits FROM courses ORDER BY code');
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $courses[] = $row;
    }
    $res->free();
}

include __DIR__ . '/header.php';
?>

<h2>Admin - Course Management</h2>

<?php if ($success): ?>
    <div class="success"><?php echo e($success); ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="error"><?php echo e($error); ?></div>
<?php endif; ?>

<section class="card">
    <h3>Add Course</h3>
    <form method="post">
        <input type="hidden" name="action" value="add">

        <label for="code">Code</label>
        <input type="text" id="code" name="code" required>

        <label for="title">Title</label>
        <input type="text" id="title" name="title" required>

        <label for="credits">Credits</label>
        <input type="number" id="credits" name="credits" min="1" max="10" required>

        <input type="submit" value="Add Course">
    </form>
</section>

<section class="card">
    <h3>Existing Courses</h3>
    <?php if (empty($courses)): ?>
        <p>No courses defined.</p>
    <?php else: ?>
        <table>
            <thead>
            <tr>
                <th>Code</th>
                <th>Title</th>
                <th>Credits</th>
                <th>Action</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($courses as $c): ?>
                <tr>
                    <td><?php echo e($c['code']); ?></td>
                    <td><?php echo e($c['title']); ?></td>
                    <td><?php echo e($c['credits']); ?></td>
                    <td>
                        <form method="post" style="display:inline;">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="course_id" value="<?php echo (int)$c['id']; ?>">
                            <input type="submit" value="Delete" onclick="return confirm('Delete this course?');">
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

<?php include __DIR__ . '/footer.php'; ?>



