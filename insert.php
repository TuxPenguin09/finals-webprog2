<?php

// Database configuration
$host = isset($_ENV['DB_HOST']) ? $_ENV['DB_HOST'] : 'db';
$dbname = isset($_ENV['DB_NAME']) ? $_ENV['DB_NAME'] : 'school_db';
$username = isset($_ENV['DB_USER']) ? $_ENV['DB_USER'] : 'root';
$password = isset($_ENV['DB_PASSWORD']) ? $_ENV['DB_PASSWORD'] : 'rootpassword';

// Check if form is submitted
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        // Create PDO connection
        $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Get form data
        $full_name = $_POST['full_name'];
        $dob = $_POST['dob'];
        $gender = $_POST['gender'];
        $course = $_POST['course'];
        $year_level = $_POST['year_level'];
        $contact_number = $_POST['contact_number'];
        $email = $_POST['email'];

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

        // Prepare Insert student
        $sql = "INSERT INTO students (full_name, dob, gender, course, year_level, contact_number, email) 
                VALUES (:full_name, :dob, :gender, :course, :year_level, :contact_number, :email)";
        
        $stmt = $pdo->prepare($sql);
        
        // Bind parameters
        $stmt->bindParam(':full_name', $full_name);
        $stmt->bindParam(':dob', $dob);
        $stmt->bindParam(':gender', $gender);
        $stmt->bindParam(':course', $course);
        $stmt->bindParam(':year_level', $year_level);
        $stmt->bindParam(':contact_number', $contact_number);
        $stmt->bindParam(':email', $email);
        
        // Execute the statement
        if ($stmt->execute()) {
            // Get the inserted student ID
            $student_id = $pdo->lastInsertId();

            // Handle file upload using student ID as filename
            if (isset($_FILES['student_photo']) && $_FILES['student_photo']['error'] == 0) {
                $file_extension = pathinfo($_FILES['student_photo']['name'], PATHINFO_EXTENSION);
                
                // Use student ID as filename: ID.extension (e.g., 1.jpg, 2.png)
                $new_filename = $student_id;
                $photo_path = $upload_dir . $new_filename;
                
                if (move_uploaded_file($_FILES['student_photo']['tmp_name'], $photo_path)) {
                    $upload_success = true;
                } else {
                    // If file upload fails, we might want to delete the student record or just continue without the photo
                    throw new Exception("Failed to upload file");
                }
            }

            echo "<script>
                    alert('Student registration successful! Student ID: $student_id');
                    window.location.href = 'form.html';
                  </script>";
        } else {
            echo "<script>
                    alert('Error: Unable to register student');
                    window.history.back();
                  </script>";
        }
        
    } catch (PDOException $e) {
        echo "<script>
                alert('Database Error: " . $e->getMessage() . "');
                window.history.back();
              </script>";
    } catch (Exception $e) {
        echo "<script>
                alert('Error: " . $e->getMessage() . "');
                window.history.back();
              </script>";
    }
} else {
    // Redirect to form if accessed directly
    header('Location: form.html');
    exit();
}
?>