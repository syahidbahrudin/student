<?php
// header.php
// Simple header layout and navigation bar.
require_once __DIR__ . '/config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Online Student Portal</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
<header class="site-header">
    <div class="container">
        <h1 class="logo">Online Student Portal</h1>
        <?php if (!empty($_SESSION['student_id'])): ?>
            <?php if (!empty($_SESSION['is_admin'])): ?>
                <!-- Admin navigation: keep separate from student pages -->
                <nav class="nav">
                    <a href="admin_dashboard.php">Admin Dashboard</a>
                    <a href="admin_courses.php">Courses</a>
                    <a href="admin_grades.php">Grades</a>
                    <a href="admin_signup.php">Admin Users</a>
                    <a href="logout.php" class="logout-link">Logout</a>
                </nav>
            <?php else: ?>
                <!-- Student navigation -->
                <nav class="nav">
                    <a href="dashboard.php">Dashboard</a>
                    <a href="register_courses.php">Register Courses</a>
                    <a href="view_grades.php">View Grades</a>
                    <a href="pay_fees.php">Pay Fees</a>
                    <a href="account.php">Account</a>
                    <a href="logout.php" class="logout-link">Logout</a>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</header>
<main class="container">


