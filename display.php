<?php
// Database configuration
$host = isset($_ENV['DB_HOST']) ? $_ENV['DB_HOST'] : 'db';
$dbname = isset($_ENV['DB_NAME']) ? $_ENV['DB_NAME'] : 'school_db';
$username = isset($_ENV['DB_USER']) ? $_ENV['DB_USER'] : 'root';
$password = isset($_ENV['DB_PASSWORD']) ? $_ENV['DB_PASSWORD'] : 'rootpassword';

try {
    // Create PDO connection
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Fetch all students
    $sql = "SELECT * FROM students ORDER BY created_at DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    echo "Database Error: " . $e->getMessage();
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Records Dashboard</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        .dashboard-container {
            max-width: 1200px;
            width: 95%;
            background: #ffffff;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
            margin: 20px auto;
        }
        
        .dashboard-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 10px;
        }
        
        .add-new-btn {
            background: #3b6ea5;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            text-decoration: none;
            font-weight: bold;
            transition: background 0.3s;
        }
        
        .add-new-btn:hover {
            background: #2b3b55;
        }
        
        .students-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        
        .students-table th,
        .students-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        
        .students-table th {
            background: #f8f9fa;
            font-weight: bold;
            color: #2b3b55;
        }
        
        .students-table tr:hover {
            background: #f5f5f5;
        }
        
        .photo-cell {
            text-align: center;
        }
        
        .student-photo {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #3b6ea5;
        }
        
        .no-photo {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: #f0f0f0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            color: #666;
            border: 2px solid #ddd;
        }
        
        .action-buttons {
            display: flex;
            gap: 5px;
            flex-wrap: wrap;
        }
        
        .edit-btn, .delete-btn {
            padding: 6px 12px;
            border: none;
            border-radius: 3px;
            text-decoration: none;
            font-size: 12px;
            font-weight: bold;
            cursor: pointer;
            transition: background 0.3s;
        }
        
        .edit-btn {
            background: #28a745;
            color: white;
        }
        
        .edit-btn:hover {
            background: #218838;
        }
        
        .delete-btn {
            background: #dc3545;
            color: white;
        }
        
        .delete-btn:hover {
            background: #c82333;
        }
        
        .no-records {
            text-align: center;
            padding: 40px;
            color: #666;
            font-style: italic;
        }
        
        .search-box {
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 5px;
            width: 300px;
            max-width: 100%;
        }
        
        @media (max-width: 768px) {
            .dashboard-container {
                padding: 15px;
            }
            
            .students-table {
                font-size: 14px;
            }
            
            .students-table th,
            .students-table td {
                padding: 8px 4px;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .search-box {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <div class="dashboard-header">
            <div class="main-title">Student Records Dashboard</div>
            <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                <input type="text" id="searchInput" class="search-box" placeholder="Search students...">
                <a href="form.html" class="add-new-btn">+ Add New Student</a>
            </div>
        </div>
        
        <div style="margin-bottom: 15px;">
            <strong>Total Students: </strong><span id="totalCount"><?php echo count($students); ?></span>
        </div>
        
        <?php if (empty($students)): ?>
            <div class="no-records">
                <p>No student records found.</p>
                <p><a href="form.html" class="add-new-btn">Add the first student</a></p>
            </div>
        <?php else: ?>
            <table class="students-table" id="studentsTable">
                <thead>
                    <tr>
                        <th>Photo</th>
                        <th>ID</th>
                        <th>Full Name</th>
                        <th>DOB</th>
                        <th>Gender</th>
                        <th>Course</th>
                        <th>Year</th>
                        <th>Contact</th>
                        <th>Email</th>
                        <th>Registered</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($students as $student): ?>
                        <tr>
                            <td class="photo-cell">
                                <?php
                                // Check for photo files with different extensions
                                $photo_found = false;
                                $extensions = ['jpg', 'jpeg', 'png', 'gif'];
                                foreach ($extensions as $ext) {
                                    $photo_path = "uploads/students/{$student['id']}.{$ext}";
                                    if (file_exists($photo_path)) {
                                        echo "<img src='{$photo_path}' alt='Student Photo' class='student-photo'>";
                                        $photo_found = true;
                                        break;
                                    }
                                }
                                if (!$photo_found) {
                                    echo "<div class='no-photo'>No Photo</div>";
                                }
                                ?>
                            </td>
                            <td><?php echo htmlspecialchars($student['id']); ?></td>
                            <td><?php echo htmlspecialchars($student['full_name']); ?></td>
                            <td><?php echo htmlspecialchars($student['dob']); ?></td>
                            <td><?php echo htmlspecialchars($student['gender']); ?></td>
                            <td><?php echo htmlspecialchars($student['course']); ?></td>
                            <td><?php echo htmlspecialchars($student['year_level']); ?></td>
                            <td><?php echo htmlspecialchars($student['contact_number']); ?></td>
                            <td><?php echo htmlspecialchars($student['email']); ?></td>
                            <td><?php echo date('M j, Y', strtotime($student['created_at'])); ?></td>
                            <td>
                                <div class="action-buttons">
                                    <a href="update.php?id=<?php echo $student['id']; ?>" class="edit-btn">Edit</a>
                                    <button onclick="confirmDelete(<?php echo $student['id']; ?>)" class="delete-btn">Delete</button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
    
    <script>
        // Search functionality
        document.getElementById('searchInput').addEventListener('keyup', function() {
            const searchValue = this.value.toLowerCase();
            const table = document.getElementById('studentsTable');
            const rows = table.getElementsByTagName('tr');
            let visibleCount = 0;
            
            for (let i = 1; i < rows.length; i++) { // Skip header row
                const row = rows[i];
                const cells = row.getElementsByTagName('td');
                let found = false;
                
                for (let j = 1; j < cells.length - 1; j++) { // Skip photo and actions columns
                    if (cells[j].textContent.toLowerCase().includes(searchValue)) {
                        found = true;
                        break;
                    }
                }
                
                if (found) {
                    row.style.display = '';
                    visibleCount++;
                } else {
                    row.style.display = 'none';
                }
            }
            
            document.getElementById('totalCount').textContent = visibleCount;
        });
        
        // Delete confirmation
        function confirmDelete(studentId) {
            if (confirm('Are you sure you want to delete this student record? This action cannot be undone.')) {
                window.location.href = 'delete.php?id=' + studentId;
            }
        }
    </script>
</body>
</html>