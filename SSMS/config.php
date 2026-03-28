<?php
// config.php
session_start();

define('BASE_URL', 'http://localhost/scholarship_system/');
define('SITE_NAME', 'St. Cecilia College - Scholarship Management System');
define('SCHOOL_NAME', 'St. Cecilia College - Minglanilla, Cebu');
define('UPLOAD_PATH', __DIR__ . '/uploads/');
define('MAX_FILE_SIZE', 5242880); // 5MB

// Create upload directory if not exists
if (!file_exists(UPLOAD_PATH)) {
    mkdir(UPLOAD_PATH, 0777, true);
    mkdir(UPLOAD_PATH . 'transcripts/', 0777, true);
    mkdir(UPLOAD_PATH . 'recommendations/', 0777, true);
    mkdir(UPLOAD_PATH . 'profiles/', 0777, true);
}

// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'scholarship_system');
define('DB_USER', 'root');
define('DB_PASS', '');

// Timezone
date_default_timezone_set('Asia/Manila');

// Error reporting for development
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Function to get database connection
function getConnection() {
    try {
        $conn = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $conn->exec("set names utf8");
        return $conn;
    } catch(PDOException $exception) {
        die("Connection error: " . $exception->getMessage());
    }
}

// Helper functions
function sanitize($input) {
    return htmlspecialchars(strip_tags(trim($input)));
}

function formatDate($date) {
    return date('F j, Y', strtotime($date));
}

function getStatusBadge($status) {
    $badges = [
        'pending' => 'warning',
        'reviewing' => 'info',
        'approved' => 'success',
        'rejected' => 'danger',
        'open' => 'success',
        'closed' => 'danger',
        'active' => 'success',
        'inactive' => 'danger',
        'pending_approval' => 'warning'
    ];
    $color = $badges[$status] ?? 'secondary';
    return "<span class='badge bg-$color'>" . ucfirst($status) . "</span>";
}

function generateNotification($user_id, $title, $message) {
    $conn = getConnection();
    $query = "INSERT INTO notifications (user_id, title, message) VALUES (:user_id, :title, :message)";
    $stmt = $conn->prepare($query);
    return $stmt->execute([
        ':user_id' => $user_id,
        ':title' => $title,
        ':message' => $message
    ]);
}

function getUnreadNotifications($user_id) {
    $conn = getConnection();
    $stmt = $conn->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$user_id]);
    return $stmt->fetchColumn();
}

function uploadFile($file, $type = 'document') {
    $target_dir = UPLOAD_PATH . $type . '/';
    if (!file_exists($target_dir)) {
        mkdir($target_dir, 0777, true);
    }
    
    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed_extensions = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'];
    
    if (!in_array($file_extension, $allowed_extensions)) {
        return ['success' => false, 'message' => 'Invalid file type. Allowed: PDF, DOC, DOCX, JPG, PNG'];
    }
    
    if ($file['size'] > MAX_FILE_SIZE) {
        return ['success' => false, 'message' => 'File too large. Max size: 5MB'];
    }
    
    $file_name = time() . '_' . uniqid() . '.' . $file_extension;
    $target_file = $target_dir . $file_name;
    
    if (move_uploaded_file($file['tmp_name'], $target_file)) {
        return ['success' => true, 'filename' => $type . '/' . $file_name];
    }
    
    return ['success' => false, 'message' => 'Upload failed'];
}

function requireLogin() {
    if(!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit();
    }
}

function requireRole($role) {
    requireLogin();
    if($_SESSION['role'] != $role && $_SESSION['role'] != 'admin') {
        header("Location: dashboard.php");
        exit();
    }
}

function generateStudentId() {
    $conn = getConnection();
    $year = date('Y');
    $prefix = 'SCC-' . $year . '-';
    
    $stmt = $conn->prepare("SELECT MAX(CAST(SUBSTRING(student_id, -4) AS UNSIGNED)) as last_num FROM users WHERE student_id LIKE :prefix");
    $stmt->execute([':prefix' => $prefix . '%']);
    $result = $stmt->fetch();
    $last_num = $result['last_num'] ?? 0;
    $new_num = str_pad($last_num + 1, 4, '0', STR_PAD_LEFT);
    
    return $prefix . $new_num;
}

function validatePhilippineMobile($number) {
    $pattern = '/^(09|\+639|639)\d{9}$/';
    return preg_match($pattern, $number);
}

function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

function validatePassword($password) {
    $errors = [];
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters';
    }
    if (!preg_match('/[A-Z]/', $password)) {
        $errors[] = 'Password must contain at least one uppercase letter';
    }
    if (!preg_match('/[a-z]/', $password)) {
        $errors[] = 'Password must contain at least one lowercase letter';
    }
    if (!preg_match('/[0-9]/', $password)) {
        $errors[] = 'Password must contain at least one number';
    }
    if (!preg_match('/[!@#$%^&*(),.?":{}|<>]/', $password)) {
        $errors[] = 'Password must contain at least one special character';
    }
    return $errors;
}

// Function to hash password (for creating new users)
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

// Function to verify password
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}
?>