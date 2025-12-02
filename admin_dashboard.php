<?php
require_once __DIR__ . '/config.php';

if (empty($_SESSION['student_id']) || empty($_SESSION['is_admin'])) {
    header('Location: index.php');
    exit;
}

include __DIR__ . '/header.php';
?>

<h2>Admin Dashboard</h2>
<p>Use these tools to manage students, courses, and grades.</p>

<div class="card-list">
    <div class="card">
        <h3>Manage Courses</h3>
        <p>Add or remove courses available for registration.</p>
        <a href="admin_courses.php">Go to Course Management</a>
    </div>
    <div class="card">
        <h3>Manage Grades</h3>
        <p>Assign grades to students for registered courses.</p>
        <a href="admin_grades.php">Go to Grades Management</a>
    </div>
    <div class="card">
        <h3>Create Admin User</h3>
        <p>Create additional administrator accounts.</p>
        <a href="admin_signup.php">Create Admin</a>
    </div>
</div>

<?php include __DIR__ . '/footer.php'; ?>



