<?php
// functions.php

// Prevent multiple inclusions
if (!function_exists('sanitize')) {

    function sanitize($input) {
        return htmlspecialchars(strip_tags(trim($input)));
    }

    function generateNotification($user_id, $title, $message) {
        require_once 'database.php';
        $db = new Database();
        $conn = $db->getConnection();
        
        $query = "INSERT INTO notifications (user_id, title, message) VALUES (:user_id, :title, :message)";
        $stmt = $conn->prepare($query);
        return $stmt->execute([
            ':user_id' => $user_id,
            ':title' => $title,
            ':message' => $message
        ]);
    }

    function getUnreadNotifications($user_id) {
        require_once 'database.php';
        $db = new Database();
        $conn = $db->getConnection();
        
        $stmt = $conn->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
        $stmt->execute([$user_id]);
        return $stmt->fetchColumn();
    }

    function formatDate($date) {
        return date('F j, Y', strtotime($date));
    }

    function formatDateTime($datetime) {
        return date('F j, Y g:i A', strtotime($datetime));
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
            'inactive' => 'secondary'
        ];
        
        $color = $badges[$status] ?? 'secondary';
        return "<span class='badge bg-$color'>" . ucfirst($status) . "</span>";
    }

    function uploadFile($file, $type = 'documents') {
        $target_dir = UPLOAD_PATH . $type . '/';
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        
        $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed_extensions = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'];
        
        if (!in_array($file_extension, $allowed_extensions)) {
            return ['success' => false, 'message' => 'Invalid file type. Allowed: PDF, DOC, DOCX, JPG, PNG'];
        }
        
        if ($file['size'] > 5242880) {
            return ['success' => false, 'message' => 'File too large. Maximum size: 5MB'];
        }
        
        $file_name = time() . '_' . uniqid() . '.' . $file_extension;
        $target_file = $target_dir . $file_name;
        
        if (move_uploaded_file($file['tmp_name'], $target_file)) {
            return ['success' => true, 'filename' => $type . '/' . $file_name];
        }
        
        return ['success' => false, 'message' => 'Failed to upload file'];
    }

    function redirectToDashboard() {
        switch($_SESSION['role']) {
            case 'admin':
                header("Location: manage_scholarships.php");
                break;
            case 'reviewer':
                header("Location: review_applications.php");
                break;
            default:
                header("Location: dashboard.php");
        }
        exit();
    }

    function isAdmin() {
        return isset($_SESSION['role']) && $_SESSION['role'] == 'admin';
    }

    function isStudent() {
        return isset($_SESSION['role']) && $_SESSION['role'] == 'student';
    }

    function isReviewer() {
        return isset($_SESSION['role']) && $_SESSION['role'] == 'reviewer';
    }
}
?>