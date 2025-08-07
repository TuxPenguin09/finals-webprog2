<?php
// Database configuration
$host = isset($_ENV['DB_HOST']) ? $_ENV['DB_HOST'] : 'db';
$dbname = isset($_ENV['DB_NAME']) ? $_ENV['DB_NAME'] : 'school_db';
$username = isset($_ENV['DB_USER']) ? $_ENV['DB_USER'] : 'root';
$password = isset($_ENV['DB_PASSWORD']) ? $_ENV['DB_PASSWORD'] : 'rootpassword';

try {
    // Check if ID is provided
    if (!isset($_GET['id']) || empty($_GET['id'])) {
        header('Location: display.php');
        exit();
    }
    
    $student_id = (int)$_GET['id'];
    
    // Create PDO connection
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // First, get student info for confirmation
    $sql = "SELECT full_name FROM students WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':id', $student_id);
    $stmt->execute();
    $student = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$student) {
        echo "<script>
                alert('Student record not found!');
                window.location.href = 'display.php';
              </script>";
        exit();
    }
    
    // Delete the student record
    $sql = "DELETE FROM students WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':id', $student_id);
    
    if ($stmt->execute()) {
        // Also delete the photo files if they exist
        $upload_dir = '/var/www/html/uploads/students/';
        $extensions = ['jpg', 'jpeg', 'png', 'gif'];
        
        foreach ($extensions as $ext) {
            $photo_path = $upload_dir . $student_id . '.' . $ext;
            if (file_exists($photo_path)) {
                unlink($photo_path);
                break;
            }
        }
        
        echo "<script>
                alert('Student record for \"" . addslashes($student['full_name']) . "\" has been deleted successfully!');
                window.location.href = 'display.php';
              </script>";
    } else {
        echo "<script>
                alert('Error: Unable to delete student record!');
                window.location.href = 'display.php';
              </script>";
    }
    
} catch (PDOException $e) {
    echo "<script>
            alert('Database Error: " . addslashes($e->getMessage()) . "');
            window.location.href = 'display.php';
          </script>";
} catch (Exception $e) {
    echo "<script>
            alert('Error: " . addslashes($e->getMessage()) . "');
            window.location.href = 'display.php';
          </script>";
}
?>