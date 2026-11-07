<?php
// public/edit_student.php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit; }
require_once __DIR__ . '/../config/database.php';

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM students WHERE student_id = ?");
$stmt->execute([$id]);
$student = $stmt->fetch();

if (!$student) {
    header("Location: dashboard.php");
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $sql = "UPDATE students SET student_number=?, first_name=?, last_name=?, email=?, program=?, year_level=?, status=? WHERE student_id=?";
        $pdo->prepare($sql)->execute([
            trim($_POST['student_number']),
            trim($_POST['first_name']),
            trim($_POST['last_name']),
            trim($_POST['email']),
            trim($_POST['program']),
            (int)$_POST['year_level'],
            $_POST['status'],
            $id
        ]);
        header("Location: dashboard.php");
        exit;
    } catch (PDOException $e) {
        $error = "Update failed: Student Number or Email already exists.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>SIS // Edit Student</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <nav class="navbar">
        <a href="dashboard.php" class="nav-brand">SIS // Admin Portal</a>
        <div class="nav-links">
            <a href="dashboard.php">Back to Students</a>
        </div>
    </nav>

    <div class="container">
        <div class="card">
            <h3>Edit Student: <?= htmlspecialchars($student['student_number']) ?></h3>
            <?php if ($error): ?><div class="alert"><?= htmlspecialchars($error) ?></div><?php endif; ?>
            <form method="POST">
                <div class="form-grid">
                    <input type="text" name="student_number" value="<?= htmlspecialchars($student['student_number']) ?>" required>
                    <input type="text" name="first_name" value="<?= htmlspecialchars($student['first_name']) ?>" required>
                    <input type="text" name="last_name" value="<?= htmlspecialchars($student['last_name']) ?>" required>
                    <input type="email" name="email" value="<?= htmlspecialchars($student['email']) ?>" required>
                    <select name="program" required>
                        <option value="BSCS" <?= $student['program'] === 'BSCS' ? 'selected' : '' ?>>BSCS</option>
                        <option value="BSIT" <?= $student['program'] === 'BSIT' ? 'selected' : '' ?>>BSIT</option>
                        <option value="BSIS" <?= $student['program'] === 'BSIS' ? 'selected' : '' ?>>BSIS</option>
                    </select>
                    <input type="number" name="year_level" value="<?= (int)$student['year_level'] ?>" min="1" max="4" required>
                    <select name="status" required>
                        <option value="Active" <?= $student['status'] === 'Active' ? 'selected' : '' ?>>Active</option>
                        <option value="Inactive" <?= $student['status'] === 'Inactive' ? 'selected' : '' ?>>Inactive</option>
                        <option value="Graduated" <?= $student['status'] === 'Graduated' ? 'selected' : '' ?>>Graduated</option>
                    </select>
                </div>
                <button type="submit" class="btn">Save Changes</button>
                <a href="dashboard.php" class="btn btn-danger">Cancel</a>
            </form>
        </div>
    </div>
</body>
</html>