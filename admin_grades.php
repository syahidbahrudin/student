<?php
require_once __DIR__ . '/config.php';

if (empty($_SESSION['student_id']) || empty($_SESSION['is_admin'])) {
    header('Location: index.php');
    exit;
}

$error = '';
$success = '';

// Fetch students and courses for dropdowns.
$students = [];
$res = $conn->query('SELECT id, username, full_name FROM students ORDER BY username');
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $students[] = $row;
    }
    $res->free();
}

$courses = [];
$res = $conn->query('SELECT id, code, title FROM courses ORDER BY code');
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $courses[] = $row;
    }
    $res->free();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $studentId = (int)($_POST['student_id'] ?? 0);
    $courseId  = (int)($_POST['course_id'] ?? 0);
    $grade     = strtoupper(trim($_POST['grade'] ?? ''));
    $semester  = trim($_POST['semester'] ?? '');

    if ($studentId <= 0 || $courseId <= 0 || $grade === '' || $semester === '') {
        $error = 'Please select student, course, and provide grade and semester.';
    } else {
        $stmt = $conn->prepare('INSERT INTO grades (student_id, course_id, grade, semester) VALUES (?, ?, ?, ?)');
        if ($stmt) {
            $stmt->bind_param('iiss', $studentId, $courseId, $grade, $semester);
            if ($stmt->execute()) {
                $success = 'Grade recorded.';
            } else {
                $error = 'Could not record grade.';
            }
            $stmt->close();
        } else {
            $error = 'Could not record grade.';
        }
    }
}

include __DIR__ . '/header.php';
?>

<h2>Admin - Grades Management</h2>

<?php if ($success): ?>
    <div class="success"><?php echo e($success); ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="error"><?php echo e($error); ?></div>
<?php endif; ?>

<section class="card">
    <h3>Assign Grade</h3>
    <form method="post">
        <label for="student_id">Student</label>
        <select id="student_id" name="student_id" required>
            <option value="">-- Select Student --</option>
            <?php foreach ($students as $s): ?>
                <option value="<?php echo (int)$s['id']; ?>">
                    <?php echo e($s['username'] . ' - ' . $s['full_name']); ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label for="course_id">Course</label>
        <select id="course_id" name="course_id" required>
            <option value="">-- Select Course --</option>
            <?php foreach ($courses as $c): ?>
                <option value="<?php echo (int)$c['id']; ?>">
                    <?php echo e($c['code'] . ' - ' . $c['title']); ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label for="grade">Grade (e.g., A, B+)</label>
        <input type="text" id="grade" name="grade" required>

        <label for="semester">Semester</label>
        <input type="text" id="semester" name="semester" required placeholder="e.g., Fall 2025">

        <input type="submit" value="Save Grade">
    </form>
</section>

<?php include __DIR__ . '/footer.php'; ?>



