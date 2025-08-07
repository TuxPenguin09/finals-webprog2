<?php
// Database configuration
$host = isset($_ENV['DB_HOST']) ? $_ENV['DB_HOST'] : 'db';
$dbname = isset($_ENV['DB_NAME']) ? $_ENV['DB_NAME'] : 'school_db';
$username = isset($_ENV['DB_USER']) ? $_ENV['DB_USER'] : 'root';
$password = isset($_ENV['DB_PASSWORD']) ? $_ENV['DB_PASSWORD'] : 'rootpassword';

$student = null;
$error = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Check if ID is provided
    if (!isset($_GET['id']) || empty($_GET['id'])) {
        header('Location: display.php');
        exit();
    }
    
    $student_id = (int)$_GET['id'];
    
    // Handle form submission
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        // Get form data
        $full_name = trim($_POST['full_name']);
        $dob = $_POST['dob'];
        $gender = $_POST['gender'];
        $course = trim($_POST['course']);
        $year_level = $_POST['year_level'];
        $contact_number = trim($_POST['contact_number']);
        $email = trim($_POST['email']);
        
        // Server-side validation
        if (empty($full_name) || empty($dob) || empty($gender) || empty($course) || 
            empty($contact_number) || empty($email)) {
            throw new Exception("All fields are required");
        }
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception("Invalid email format");
        }
        
        if ($year_level < 1 || $year_level > 5) {
            throw new Exception("Year level must be between 1 and 5");
        }
        
        // Update student data
        $sql = "UPDATE students SET full_name = :full_name, dob = :dob, gender = :gender, 
                course = :course, year_level = :year_level, contact_number = :contact_number, 
                email = :email WHERE id = :id";
        
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':full_name', $full_name);
        $stmt->bindParam(':dob', $dob);
        $stmt->bindParam(':gender', $gender);
        $stmt->bindParam(':course', $course);
        $stmt->bindParam(':year_level', $year_level);
        $stmt->bindParam(':contact_number', $contact_number);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':id', $student_id);
        
        if ($stmt->execute()) {
            // Handle photo update if provided
            if (isset($_FILES['student_photo']) && $_FILES['student_photo']['error'] == 0) {
                $upload_dir = '/var/www/html/uploads/students/';
                
                // Validate file type
                $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
                $file_type = $_FILES['student_photo']['type'];
                
                if (in_array($file_type, $allowed_types)) {
                    // Check file size (max 5MB)
                    if ($_FILES['student_photo']['size'] <= 5 * 1024 * 1024) {
                        // Remove old photo files
                        $extensions = ['jpg', 'jpeg', 'png', 'gif'];
                        foreach ($extensions as $ext) {
                            $old_photo = $upload_dir . $student_id . '.' . $ext;
                            if (file_exists($old_photo)) {
                                unlink($old_photo);
                            }
                        }
                        
                        // Upload new photo
                        $file_extension = pathinfo($_FILES['student_photo']['name'], PATHINFO_EXTENSION);
                        $new_filename = $student_id . '.' . $file_extension;
                        $photo_path = $upload_dir . $new_filename;
                        
                        move_uploaded_file($_FILES['student_photo']['tmp_name'], $photo_path);
                    }
                }
            }
            
            echo "<script>
                    alert('Student record updated successfully!');
                    window.location.href = 'display.php';
                  </script>";
        } else {
            throw new Exception("Failed to update student record");
        }
    }
    
    // Fetch student data for the form
    $sql = "SELECT * FROM students WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':id', $student_id);
    $stmt->execute();
    $student = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$student) {
        header('Location: display.php');
        exit();
    }
    
} catch (PDOException $e) {
    $error = "Database Error: " . $e->getMessage();
} catch (Exception $e) {
    $error = "Error: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Student Record</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        .back-btn {
            background: #6c757d;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            text-decoration: none;
            font-weight: bold;
            margin-bottom: 20px;
            display: inline-block;
            transition: background 0.3s;
        }
        
        .back-btn:hover {
            background: #545b62;
        }
        
        .current-photo {
            text-align: center;
            margin: 15px 0;
        }
        
        .current-photo img {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #3b6ea5;
        }
        
        .error-message {
            color: #e74c3c;
            font-size: 0.875rem;
            margin-top: 5px;
            display: block;
            min-height: 1rem;
        }
        
        .button-group {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }
        
        .button-group button,
        .button-group a {
            flex: 1;
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="display.php" class="back-btn">← Back to Dashboard</a>
        
        <div class="main-title">Update Student Record</div>
        
        <?php if ($error): ?>
            <div style="color: red; margin-bottom: 15px; text-align: center;">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <form id="updateForm" method="post" enctype="multipart/form-data">
            <label for="full-name">Full Name</label>
            <input type="text" name="full_name" id="full-name" value="<?php echo htmlspecialchars($student['full_name']); ?>" required />
            <span class="error-message" id="full-name-error"></span>
            
            <label for="dob">Date of Birth</label>
            <input type="date" name="dob" id="dob" value="<?php echo htmlspecialchars($student['dob']); ?>" required />
            <span class="error-message" id="dob-error"></span>
            
            <div class="radio-group">
                <label>Gender:</label>
                <label>
                    <input type="radio" name="gender" value="Male" <?php echo ($student['gender'] == 'Male') ? 'checked' : ''; ?> required /> Male
                </label>
                <label>
                    <input type="radio" name="gender" value="Female" <?php echo ($student['gender'] == 'Female') ? 'checked' : ''; ?> required /> Female
                </label>
                <label>
                    <input type="radio" name="gender" value="Other" <?php echo ($student['gender'] == 'Other') ? 'checked' : ''; ?> required /> Other
                </label>
            </div>
            <span class="error-message" id="gender-error"></span>
            
            <label for="course">Course or Program</label>
            <input type="text" name="course" id="course" value="<?php echo htmlspecialchars($student['course']); ?>" required />
            <span class="error-message" id="course-error"></span>
            
            <label for="year-level">Year Level</label>
            <input type="number" name="year_level" id="year-level" min="1" max="5" value="<?php echo htmlspecialchars($student['year_level']); ?>" required />
            <span class="error-message" id="year-level-error"></span>
            
            <label for="contact-number">Contact Number</label>
            <input type="text" name="contact_number" id="contact-number" value="<?php echo htmlspecialchars($student['contact_number']); ?>" required />
            <span class="error-message" id="contact-number-error"></span>
            
            <label for="email">Email Address</label>
            <input type="email" name="email" id="email" value="<?php echo htmlspecialchars($student['email']); ?>" required />
            <span class="error-message" id="email-error"></span>
            
            <label>Current Photo</label>
            <div class="current-photo">
                <?php
                $photo_found = false;
                $extensions = ['jpg', 'jpeg', 'png', 'gif'];
                foreach ($extensions as $ext) {
                    $photo_path = "uploads/students/{$student['id']}.{$ext}";
                    if (file_exists($photo_path)) {
                        echo "<img src='{$photo_path}' alt='Current Photo'>";
                        $photo_found = true;
                        break;
                    }
                }
                if (!$photo_found) {
                    echo "<p>No photo available</p>";
                }
                ?>
            </div>
            
            <label for="student-photo">Update Photo (Optional)</label>
            <input type="file" name="student_photo" id="student-photo" accept="image/jpeg,image/jpg,image/png,image/gif" />
            <span class="error-message" id="photo-error"></span>
            <small>Leave empty to keep current photo. Max size: 5MB</small>
            
            <div class="button-group">
                <button type="submit" class="register-btn">Update Student</button>
                <a href="display.php" class="reset-btn" style="text-align: center; text-decoration: none; display: flex; align-items: center; justify-content: center;">Cancel</a>
            </div>
        </form>
    </div>
    
    <script>
        document.getElementById('updateForm').addEventListener('submit', function(e) {
            if (!confirm('Are you sure you want to update this student record?')) {
                e.preventDefault();
                return false;
            }
        });
        
        // Photo validation
        document.getElementById('student-photo').addEventListener('change', function() {
            const file = this.files[0];
            const errorElement = document.getElementById('photo-error');
            
            if (file) {
                const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
                const maxSize = 5 * 1024 * 1024; // 5MB
                
                if (!allowedTypes.includes(file.type)) {
                    errorElement.textContent = 'Please upload a valid image file (JPEG, PNG, or GIF)';
                    this.value = '';
                } else if (file.size > maxSize) {
                    errorElement.textContent = 'File size must be less than 5MB';
                    this.value = '';
                } else {
                    errorElement.textContent = '';
                }
            }
        });
    </script>
</body>
</html>