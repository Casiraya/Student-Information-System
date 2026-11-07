<?php
// public/courses.php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit; }
require_once __DIR__ . '/../config/database.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'add_course') {
        try {
            $stmt = $pdo->prepare("INSERT INTO courses (course_code, course_name, units) VALUES (?, ?, ?)");
            $stmt->execute([strtoupper(trim($_POST['course_code'])), trim($_POST['course_name']), (int)$_POST['units']]);
            header("Location: courses.php");
            exit;
        } catch (PDOException $e) {
            $error = "Course code already exists.";
        }
    }
    if ($action === 'delete_course') {
        $stmt = $pdo->prepare("DELETE FROM courses WHERE course_id = ?");
        $stmt->execute([(int)$_POST['course_id']]);
        header("Location: courses.php");
        exit;
    }
}

$courses = $pdo->query("SELECT * FROM courses ORDER BY course_code ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>SIS // Courses</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <nav class="navbar">
        <a href="dashboard.php" class="nav-brand">SIS // Admin Portal</a>
        <div class="nav-links">
            <a href="dashboard.php">Students</a>
            <a href="courses.php" class="active">Courses</a>
            <a href="enrollments.php">Enrollments & Grades</a>
            <a href="logout.php" class="btn btn-danger btn-sm">Logout</a>
        </div>
    </nav>

    <div class="container">
        <?php if ($error): ?><div class="alert"><?= htmlspecialchars($error) ?></div><?php endif; ?>

        <div class="card">
            <h3>Add New Course</h3>
            <form method="POST">
                <input type="hidden" name="action" value="add_course">
                <div class="form-grid">
                    <input type="text" name="course_code" placeholder="Course Code (e.g. CS101)" required>
                    <input type="text" name="course_name" placeholder="Course Name" required>
                    <input type="number" name="units" placeholder="Units" value="3" min="1" max="6" required>
                </div>
                <button type="submit" class="btn">+ Add Course</button>
            </form>
        </div>

        <div class="card">
            <h3>Course Catalog</h3>
            <table>
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Course Title</th>
                        <th>Units</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($courses as $c): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($c['course_code']) ?></strong></td>
                        <td><?= htmlspecialchars($c['course_name']) ?></td>
                        <td><?= (int)$c['units'] ?></td>
                        <td>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="action" value="delete_course">
                                <input type="hidden" name="course_id" value="<?= $c['course_id'] ?>">
                                <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Delete this course?');">Delete</button>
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