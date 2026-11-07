<?php
// public/dashboard.php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit; }
require_once __DIR__ . '/../config/database.php';

$error = '';

// CREATE OR DELETE STUDENT
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        try {
            $stmt = $pdo->prepare("INSERT INTO students (student_number, first_name, last_name, email, program, year_level, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                trim($_POST['student_number']),
                trim($_POST['first_name']),
                trim($_POST['last_name']),
                trim($_POST['email']),
                trim($_POST['program']),
                (int)$_POST['year_level'],
                $_POST['status']
            ]);
            header("Location: dashboard.php");
            exit;
        } catch (PDOException $e) {
            $error = "Could not add student (Duplicate Student Number or Email).";
        }
    }

    if ($action === 'delete') {
        $stmt = $pdo->prepare("DELETE FROM students WHERE student_id = ?");
        $stmt->execute([(int)$_POST['student_id']]);
        header("Location: dashboard.php");
        exit;
    }
}

// READ & SEARCH STUDENTS
$search = trim($_GET['search'] ?? '');
if ($search !== '') {
    $stmt = $pdo->prepare("SELECT * FROM students WHERE student_number LIKE ? OR first_name LIKE ? OR last_name LIKE ? OR program LIKE ? ORDER BY student_id DESC");
    $like = "%$search%";
    $stmt->execute([$like, $like, $like, $like]);
    $students = $stmt->fetchAll();
} else {
    $students = $pdo->query("SELECT * FROM students ORDER BY student_id DESC")->fetchAll();
}

// SUMMARY COUNTS
$total_students    = $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
$total_courses     = $pdo->query("SELECT COUNT(*) FROM courses")->fetchColumn();
$total_enrollments = $pdo->query("SELECT COUNT(*) FROM enrollments")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>SIS // Student Directory</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <nav class="navbar">
        <a href="dashboard.php" class="nav-brand">SIS // Admin Portal</a>
        <div class="nav-links">
            <a href="dashboard.php" class="active">Students</a>
            <a href="courses.php">Courses</a>
            <a href="enrollments.php">Enrollments & Grades</a>
            <a href="logout.php" class="btn btn-danger btn-sm">Logout (<?= htmlspecialchars($_SESSION['username']) ?>)</a>
        </div>
    </nav>

    <div class="container">
        <div class="stats-grid">
            <div class="stat-card"><span>Total Students</span><h3><?= $total_students ?></h3></div>
            <div class="stat-card"><span>Active Courses</span><h3><?= $total_courses ?></h3></div>
            <div class="stat-card"><span>Course Enrollments</span><h3><?= $total_enrollments ?></h3></div>
        </div>

        <?php if ($error): ?>
            <div class="alert"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <!-- CREATE STUDENT FORM -->
        <div class="card">
            <h3>Enroll New Student</h3>
            <form method="POST">
                <input type="hidden" name="action" value="add">
                <div class="form-grid">
                    <input type="text" name="student_number" placeholder="Student No (e.g. 2026-001)" required>
                    <input type="text" name="first_name" placeholder="First Name" required>
                    <input type="text" name="last_name" placeholder="Last Name" required>
                    <input type="email" name="email" placeholder="Email Address" required>
                    <select name="program" required>
                        <option value="BSCS">BSCS</option>
                        <option value="BSIT">BSIT</option>
                        <option value="BSIS">BSIS</option>
                    </select>
                    <input type="number" name="year_level" placeholder="Year Level (1-4)" min="1" max="4" required>
                    <select name="status" required>
                        <option value="Active">Active</option>
                        <option value="Inactive">Inactive</option>
                        <option value="Graduated">Graduated</option>
                    </select>
                </div>
                <button type="submit" class="btn">+ Add Student</button>
            </form>
        </div>

        <!-- READ & DELETE STUDENTS TABLE -->
        <div class="card">
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
                <h3 style="margin:0;">Student Directory</h3>
                <form method="GET" style="display:flex; gap:8px;">
                    <input type="text" name="search" placeholder="Search name, ID, program..." value="<?= htmlspecialchars($search) ?>" style="width:240px;">
                    <button type="submit" class="btn btn-sm">Search</button>
                    <?php if ($search): ?><a href="dashboard.php" class="btn btn-sm btn-danger">Reset</a><?php endif; ?>
                </form>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Student No.</th>
                        <th>Full Name</th>
                        <th>Email</th>
                        <th>Program & Year</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($students as $s): ?>
                    <tr>
                        <td><?= htmlspecialchars($s['student_number']) ?></td>
                        <td><?= htmlspecialchars($s['first_name'] . ' ' . $s['last_name']) ?></td>
                        <td><?= htmlspecialchars($s['email']) ?></td>
                        <td><?= htmlspecialchars($s['program']) ?> - Year <?= (int)$s['year_level'] ?></td>
                        <td>
                            <?php $badge = strtolower($s['status']); ?>
                            <span class="badge badge-<?= $badge ?>"><?= htmlspecialchars($s['status']) ?></span>
                        </td>
                        <td>
                            <a href="edit_student.php?id=<?= $s['student_id'] ?>" class="btn btn-sm">Edit</a>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="student_id" value="<?= $s['student_id'] ?>">
                                <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Delete this student and their enrollments?');">Delete</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>