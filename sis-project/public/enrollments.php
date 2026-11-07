<?php
// public/enrollments.php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit; }
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'enroll') {
        $grade = $_POST['grade'] !== '' ? $_POST['grade'] : null;
        $stmt = $pdo->prepare("INSERT INTO enrollments (student_id, course_id, semester, grade, remarks) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([
            (int)$_POST['student_id'],
            (int)$_POST['course_id'],
            trim($_POST['semester']),
            $grade,
            $_POST['remarks']
        ]);
        header("Location: enrollments.php");
        exit;
    }

    if ($action === 'update_grade') {
        $grade = $_POST['grade'] !== '' ? $_POST['grade'] : null;
        $stmt = $pdo->prepare("UPDATE enrollments SET grade = ?, remarks = ? WHERE enrollment_id = ?");
        $stmt->execute([$grade, $_POST['remarks'], (int)$_POST['enrollment_id']]);
        header("Location: enrollments.php");
        exit;
    }

    if ($action === 'delete_enrollment') {
        $stmt = $pdo->prepare("DELETE FROM enrollments WHERE enrollment_id = ?");
        $stmt->execute([(int)$_POST['enrollment_id']]);
        header("Location: enrollments.php");
        exit;
    }
}

$students = $pdo->query("SELECT student_id, student_number, first_name, last_name FROM students WHERE status = 'Active' ORDER BY last_name ASC")->fetchAll();
$courses  = $pdo->query("SELECT course_id, course_code, course_name FROM courses ORDER BY course_code ASC")->fetchAll();

$sql = "SELECT e.*, s.student_number, s.first_name, s.last_name, c.course_code, c.course_name
        FROM enrollments e
        JOIN students s ON e.student_id = s.student_id
        JOIN courses c ON e.course_id = c.course_id
        ORDER BY e.enrollment_id DESC";
$enrollments = $pdo->query($sql)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>SIS // Enrollments & Grades</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <nav class="navbar">
        <a href="dashboard.php" class="nav-brand">SIS // Admin Portal</a>
        <div class="nav-links">
            <a href="dashboard.php">Students</a>
            <a href="courses.php">Courses</a>
            <a href="enrollments.php" class="active">Enrollments & Grades</a>
            <a href="logout.php" class="btn btn-danger btn-sm">Logout</a>
        </div>
    </nav>

    <div class="container">
        <div class="card">
            <h3>Assign Student to Course</h3>
            <form method="POST">
                <input type="hidden" name="action" value="enroll">
                <div class="form-grid">
                    <select name="student_id" required>
                        <option value="">-- Select Student --</option>
                        <?php foreach ($students as $s): ?>
                            <option value="<?= $s['student_id'] ?>">
                                <?= htmlspecialchars($s['student_number'] . ' - ' . $s['last_name'] . ', ' . $s['first_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <select name="course_id" required>
                        <option value="">-- Select Course --</option>
                        <?php foreach ($courses as $c): ?>
                            <option value="<?= $c['course_id'] ?>">
                                <?= htmlspecialchars($c['course_code'] . ' - ' . $c['course_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <input type="text" name="semester" value="1st Sem 2026-2027" required>
                    <input type="number" step="0.25" min="1.00" max="5.00" name="grade" placeholder="Grade (e.g. 1.25 or blank)">
                    <select name="remarks">
                        <option value="In Progress">In Progress</option>
                        <option value="Passed">Passed</option>
                        <option value="Failed">Failed</option>
                    </select>
                </div>
                <button type="submit" class="btn">+ Enroll Student</button>
            </form>
        </div>

        <div class="card">
            <h3>Enrollment & Grade Records</h3>
            <table>
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Course</th>
                        <th>Semester</th>
                        <th>Grade & Remarks (Inline Update)</th>
                        <th>Remove</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($enrollments as $e): ?>
                    <tr>
                        <td><?= htmlspecialchars($e['student_number'] . ' - ' . $e['first_name'] . ' ' . $e['last_name']) ?></td>
                        <td><?= htmlspecialchars($e['course_code'] . ' (' . $e['course_name'] . ')') ?></td>
                        <td><?= htmlspecialchars($e['semester']) ?></td>
                        <td>
                            <form method="POST" style="display:flex; gap:6px; align-items:center;">
                                <input type="hidden" name="action" value="update_grade">
                                <input type="hidden" name="enrollment_id" value="<?= $e['enrollment_id'] ?>">
                                <input type="number" step="0.25" min="1.00" max="5.00" name="grade" value="<?= htmlspecialchars($e['grade'] ?? '') ?>" placeholder="N/A" style="width:85px; padding:6px;">
                                <select name="remarks" style="width:130px; padding:6px;">
                                    <option value="In Progress" <?= $e['remarks'] === 'In Progress' ? 'selected' : '' ?>>In Progress</option>
                                    <option value="Passed" <?= $e['remarks'] === 'Passed' ? 'selected' : '' ?>>Passed</option>
                                    <option value="Failed" <?= $e['remarks'] === 'Failed' ? 'selected' : '' ?>>Failed</option>
                                </select>
                                <button type="submit" class="btn btn-sm">Save</button>
                            </form>
                        </td>
                        <td>
                            <form method="POST">
                                <input type="hidden" name="action" value="delete_enrollment">
                                <input type="hidden" name="enrollment_id" value="<?= $e['enrollment_id'] ?>">
                                <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Remove enrollment?');">Drop</button>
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