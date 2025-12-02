<?php
require_once __DIR__ . '/config.php';

if (empty($_SESSION['student_id'])) {
    header('Location: index.php');
    exit;
}

$studentId = (int)$_SESSION['student_id'];

// Fetch grades joined with course information.
$sql = '
    SELECT c.code, c.title, c.credits, g.grade, g.semester
    FROM grades g
    INNER JOIN courses c ON g.course_id = c.id
    WHERE g.student_id = ?
    ORDER BY g.semester, c.code
';

$grades = [];
$stmt = $conn->prepare($sql);
if ($stmt) {
    $stmt->bind_param('i', $studentId);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $grades[] = $row;
    }
    $stmt->close();
}

include __DIR__ . '/header.php';
?>

<h2>Your Grades &amp; Transcript</h2>

<?php if (empty($grades)): ?>
    <p>No grades are available yet.</p>
<?php else: ?>
    <table>
        <thead>
        <tr>
            <th>Semester</th>
            <th>Course Code</th>
            <th>Course Title</th>
            <th>Credits</th>
            <th>Grade</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($grades as $g): ?>
            <tr>
                <td><?php echo e($g['semester']); ?></td>
                <td><?php echo e($g['code']); ?></td>
                <td><?php echo e($g['title']); ?></td>
                <td><?php echo e($g['credits']); ?></td>
                <td><?php echo e($g['grade']); ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<?php include __DIR__ . '/footer.php'; ?>


