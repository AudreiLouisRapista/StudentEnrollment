<?php include 'config.php'; ?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Student-Course Management</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <div class="container">
        <h1>Student-Course Management System</h1>
        <nav>
            <a href="courses.php?action=list">Manage Courses</a> |
            <a href="students.php?action=list">Manage Students</a>
        </nav>

        <h2>All Students (with Courses)</h2>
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
                foreach ($students as $student) {
                    echo "<tr>
                        <td>{$student['student_id']}</td>
                        <td>" . htmlspecialchars($student['full_name']) . "</td>
                        <td>" . htmlspecialchars($student['email']) . "</td>
                        <td>" . htmlspecialchars($student['course_name']) . "</td>
                        <td>
                            <a href='students.php?action=edit&id={$student['student_id']}'>Edit</a> |
                            <a href='students.php?action=delete&id={$student['student_id']}' onclick='return confirm(\"Are you sure you want to delete this student?\")'>Delete</a>
                        </td>
                    </tr>";
                }
                echo "</table>";
            }
        } catch (PDOException $e) {
            echo "<p class='error'>Error fetching students: " . htmlspecialchars($e->getMessage()) . "</p>";
        }
        ?>

        <h2>All Courses</h2>
        <?php
        try {
            $stmt = $pdo->query("SELECT * FROM courses ORDER BY course_id");
            $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (empty($courses)) {
                echo "<p>No courses found.</p>";
            } else {
                echo "<table>
                <tr>
                <th>ID</th>
                <th>Course Name</th>
                <th>Actions</th>
                </tr>";
                
                foreach ($courses as $course) {
                    echo "<tr>
                        <td>{$course['course_id']}</td>
                        <td>" . htmlspecialchars($course['course_name']) . "</td>
                        <td>
                            <a href='courses.php?action=edit&id={$course['course_id']}'>Edit</a> |
                            <a href='courses.php?action=delete&id={$course['course_id']}' onclick='return confirm(\"Delete this course? This will also delete related students due to foreign key.\")'>Delete</a>
                        </td>
                    </tr>";
                }
                echo "</table>";
            }
        } catch (PDOException $e) {
            echo "<p class='error'>Error fetching courses: " . htmlspecialchars($e->getMessage()) . "</p>";
        }
        ?>
    </div>
</body>
</html>