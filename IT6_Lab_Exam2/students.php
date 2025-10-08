<?php
include 'config.php';
$action = $_GET['action'] ?? '';
$message = '';
$error = '';

// Fetch courses for dropdown
$courses = [];
try {
    $stmt = $pdo->query("SELECT * FROM courses ORDER BY course_name");
    $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = 'Error fetching courses: ' . htmlspecialchars($e->getMessage());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $course_id = (int)($_POST['course_id'] ?? 0);
    
    // Validation
    if (empty($full_name)) {
        $error = 'Full name is required.';
    } elseif (strlen($full_name) < 2) {
        $error = 'Full name must be at least 2 characters long.';
    } elseif (empty($email)) {
        $error = 'Email is required.';
    } elseif (!preg_match('/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/', $email)) {
        $error = 'Invalid email format (e.g., user@example.com).';
    } elseif (empty($courses) || $course_id <= 0 || !array_filter($courses, fn($c) => $c['course_id'] == $course_id)) {
        $error = 'Please select a valid course.';
    }
    
    // Optional: Check for duplicate email (warning, not blocking)
    if (!$error) {
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM students WHERE email = ? AND student_id != ?");
            $stmt->execute([$email, $_POST['student_id'] ?? 0]);
            if ($stmt->fetchColumn() > 0) {
                $error =   'Warning: This email already exists. Continuing anyway (duplicates allowed).';
            }
        } catch (PDOException $e) {
            // Ignore check error
        }
    }
    
    if (!$error || strpos($error, 'Warning') !== false) {  // Proceed even on warning
        try {
            if ($action === 'add' || ($action === 'edit' && !empty($_POST['student_id']))) {
                $student_id = $_POST['student_id'] ?? null;
                if ($student_id) {
                    // Update
                    $stmt = $pdo->prepare("UPDATE students SET full_name = ?, email = ?, course_id = ? WHERE student_id = ?");
                    $stmt->execute([$full_name, $email, $course_id, $student_id]);
                    $message = 'Student updated successfully.';
                } else {
                    // Add
                    $stmt = $pdo->prepare("INSERT INTO students (full_name, email, course_id) VALUES (?, ?, ?)");
                    $stmt->execute([$full_name, $email, $course_id]);
                    $message = 'Student added successfully.';
                }
                header('Location: index.php');
                exit;
            }
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'FOREIGN KEY') !== false) {
                $error = 'Invalid course selected. Please choose an existing course.';
            } else {
                $error = 'Database error: ' . htmlspecialchars($e->getMessage());
            }
        }
    }
}

// Delete action (via GET)
if ($action === 'delete' && !empty($_GET['id'])) {
    try {
        $stmt = $pdo->prepare("DELETE FROM students WHERE student_id = ?");
        $stmt->execute([$_GET['id']]);
        $message = 'Student deleted successfully.';
        header('Location: index.php');
        exit;
    } catch (PDOException $e) {
        $error = 'Database error during delete: ' . htmlspecialchars($e->getMessage());
    }
}

// Fetch for edit
$student = null;
if ($action === 'edit' && !empty($_GET['id'])) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM students WHERE student_id = ?");
        $stmt->execute([$_GET['id']]);
        $student = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$student) {
            $error = 'Student not found.';
        }
    } catch (PDOException $e) {
        $error = 'Error fetching student: ' . htmlspecialchars($e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Students</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <h1>Manage Students</h1>
        <a href="index.php" class="back-link">Back to Dashboard</a>
        
        <?php if ($error): ?>
            <p class="error"><?php echo $error; ?></p>
        <?php endif; ?>
        <?php if ($message): ?>
            <p class="success"><?php echo $message; ?></p>
        <?php endif; ?>

        <?php if ($action === 'list' || empty($action)): ?>
            <h2>List of Students</h2>
            <?php
            try {
                $stmt = $pdo->query("
                    SELECT s.student_id, s.full_name, s.email, c.course_name 
                    FROM students s 
                    JOIN courses c ON s.course_id = c.course_id 
                    ORDER BY s.student_id
                ");
                $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
                if (empty($students)) {
                    echo "<p>No students found.</p>";
                } else {
                    echo "<table><tr><th>ID</th><th>Full Name</th><th>Email</th><th>Course</th><th>Actions</th></tr>";
                    foreach ($students as $s) {
                        echo "<tr>
                            <td>{$s['student_id']}</td>
                            <td>" . htmlspecialchars($s['full_name']) . "</td>
                            <td>" . htmlspecialchars($s['email']) . "</td>
                            <td>" . htmlspecialchars($s['course_name']) . "</td>
                            <td>
                                <a href='?action=edit&id={$s['student_id']}'>Edit</a> |
                                <a href='?action=delete&id={$s['student_id']}' onclick='return confirm(\"Are you sure you want to delete this student?\")'>Delete</a>
                            </td>
                        </tr>";
                    }
                    echo "</table>";
                }
            } catch (PDOException $e) {
                echo "<p class='error'>Error fetching students: " . htmlspecialchars($e->getMessage()) . "</p>";
            }
            ?>

            <h3>Add New Student</h3>
            <form method="POST" action="?action=add">
                <input type="hidden" name="action" value="add">
                <div class="form-group">
                    <label for="full_name">Full Name:</label>
                    <input type="text" id="full_name" name="full_name" required value="<?php echo htmlspecialchars($student['full_name'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label for="email">Email:</label>
                    <input type="email" id="email" name="email" required value="<?php echo htmlspecialchars($student['email'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label for="course_id">Course:</label>
                    <select id="course_id" name="course_id" required>
                        <option value="">Select a Course</option>
                        <?php foreach ($courses as $course): ?>
                            <option value="<?php echo $course['course_id']; ?>" <?php echo ($student && $student['course_id'] == $course['course_id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($course['course_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit">Add Student</button>
            </form>

        <?php elseif ($action === 'edit' && $student): ?>
            <h2>Edit Student</h2>
            <form method="POST" action="?action=edit">
                <input type="hidden" name="student_id" value="<?php echo $student['student_id']; ?>">
                <input type="hidden" name="action" value="edit">
                <div class="form-group">
                    <label for="full_name">Full Name:</label>
                    <input type="text" id="full_name" name="full_name" required value="<?php echo htmlspecialchars($student['full_name']); ?>">
                </div>
                <div class="form-group">
                    <label for="email">Email:</label>
                    <input type="email" id="email" name="email" required value="<?php echo htmlspecialchars($student['email']); ?>">
                </div>
                <div class="form-group">
                    <label for="course_id">Course:</label>
                    <select id="course_id" name="course_id" required>
                        <option value="">Select a Course</option>
                        <?php foreach ($courses as $course): ?>
                            <option value="<?php echo $course['course_id']; ?>" <?php echo ($student['course_id'] == $course['course_id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($course['course_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit">Update Student</button>
                <a href="?action=list" class="back-link">Cancel</a>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>