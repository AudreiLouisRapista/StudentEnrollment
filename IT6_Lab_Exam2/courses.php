<?php
include 'config.php';
$action = $_GET['action'] ?? '';
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $course_name = trim($_POST['course_name'] ?? '');
    
    // Validation
    if (empty($course_name)) {
        $error = 'Course name is required.';
    } elseif (strlen($course_name) < 2) {
        $error = 'Course name must be at least 2 characters long.';
    }
    
    if (!$error) {
        try {
            if ($action === 'add' || ($action === 'edit' && !empty($_POST['course_id']))) {
                $course_id = $_POST['course_id'] ?? null;
                if ($course_id) {
                    // Update
                    $stmt = $pdo->prepare("UPDATE courses SET course_name = ? WHERE course_id = ?");
                    $stmt->execute([$course_name, $course_id]);
                    $message = 'Course updated successfully.';
                } else {
                    // Add
                    $stmt = $pdo->prepare("INSERT INTO courses (course_name) VALUES (?)");
                    $stmt->execute([$course_name]);
                    $message = 'Course added successfully.';
                }
                header('Location: index.php');
                exit;
            }
        } catch (PDOException $e) {
            $error = 'Database error: ' . htmlspecialchars($e->getMessage());
        }
    }
}

// Delete action (via GET)
if ($action === 'delete' && !empty($_GET['id'])) {
    try {
        $stmt = $pdo->prepare("DELETE FROM courses WHERE course_id = ?");
        $stmt->execute([$_GET['id']]);
        $message = 'Course deleted successfully.';
        header('Location: index.php');
        exit;
    } catch (PDOException $e) {
        $error = 'Database error during delete: ' . htmlspecialchars($e->getMessage());
    }
}

// Fetch for edit
$course = null;
if ($action === 'edit' && !empty($_GET['id'])) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM courses WHERE course_id = ?");
        $stmt->execute([$_GET['id']]);
        $course = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$course) {
            $error = 'Course not found.';
        }
    } catch (PDOException $e) {
        $error = 'Error fetching course: ' . htmlspecialchars($e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Courses</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <h1>Manage Courses</h1>
        <a href="index.php" class="back-link">Back to Dashboard</a>
        
        <?php if ($error): ?>
            <p class="error"><?php echo $error; ?></p>
        <?php endif; ?>
        <?php if ($message): ?>
            <p class="success"><?php echo $message; ?></p>
        <?php endif; ?>

        <?php if ($action === 'list' || empty($action)): ?>
            <h2>List of Courses</h2>
            <?php
            try {
                $stmt = $pdo->query("SELECT * FROM courses ORDER BY course_id");
                $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
                if (empty($courses)) {
                    echo "<p>No courses found.</p>";
                } else {
                    echo "<table><tr><th>ID</th><th>Course Name</th><th>Actions</th></tr>";
                    foreach ($courses as $c) {
                        echo "<tr>
                            <td>{$c['course_id']}</td>
                            <td>" . htmlspecialchars($c['course_name']) . "</td>
                            <td>
                                <a href='?action=edit&id={$c['course_id']}'>Edit</a> |
                                <a href='?action=delete&id={$c['course_id']}' onclick='return confirm(\"Are you sure?\")'>Delete</a>
                            </td>
                        </tr>";
                    }
                    echo "</table>";
                }
            } catch (PDOException $e) {
                echo "<p class='error'>Error fetching courses: " . htmlspecialchars($e->getMessage()) . "</p>";
            }
            ?>
            <h3>Add New Course</h3>
            <form method="POST" action="?action=add">
                <input type="hidden" name="action" value="add">
                <div class="form-group">
                    <label for="course_name">Course Name:</label>
                    <input type="text" id="course_name" name="course_name" required value="<?php echo htmlspecialchars($course['course_name'] ?? ''); ?>">
                </div>
                <button type="submit">Add Course</button>
            </form>
        <?php elseif ($action === 'edit' && $course): ?>
            <h2>Edit Course</h2>
            <form method="POST" action="?action=edit">
                <input type="hidden" name="course_id" value="<?php echo $course['course_id']; ?>">
                <div class="form-group">
                    <label for="course_name">Course Name:</label>
                    <input type="text" id="course_name" name="course_name" required value="<?php echo htmlspecialchars($course['course_name']); ?>">
                </div>
                <button type="submit">Update Course</button>
                <a href="?action=list" class="back-link">Cancel</a>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>