<?php
// auth.php
require_once 'config.php';
require_once 'database.php';

if (!class_exists('Auth')) {
    class Auth {
        private $conn;
        
        public function __construct() {
            $database = new Database();
            $this->conn = $database->getConnection();
        }
        
        public function login($username, $password) {
            $query = "SELECT * FROM users WHERE (username = :username OR email = :username) AND status = 'active'";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':username', $username);
            $stmt->execute();
            
            if($stmt->rowCount() > 0) {
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
                if(password_verify($password, $user['password'])) {
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['role'] = $user['role'];
                    $_SESSION['full_name'] = $user['full_name'];
                    $_SESSION['email'] = $user['email'];
                    return true;
                }
            }
            return false;
        }
        
        public function register($data) {
            // Check if username or email exists
            $check = $this->conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
            $check->execute([$data['username'], $data['email']]);
            if($check->rowCount() > 0) {
                return ['success' => false, 'message' => 'Username or email already exists'];
            }
            
            $query = "INSERT INTO users (username, email, password, full_name, role, phone, address) 
                      VALUES (:username, :email, :password, :full_name, :role, :phone, :address)";
            
            $stmt = $this->conn->prepare($query);
            $hashed_password = password_hash($data['password'], PASSWORD_DEFAULT);
            
            try {
                $result = $stmt->execute([
                    ':username' => $data['username'],
                    ':email' => $data['email'],
                    ':password' => $hashed_password,
                    ':full_name' => $data['full_name'],
                    ':role' => $data['role'] ?? 'student',
                    ':phone' => $data['phone'] ?? '',
                    ':address' => $data['address'] ?? ''
                ]);
                
                if($result) {
                    return ['success' => true, 'user_id' => $this->conn->lastInsertId()];
                }
            } catch(PDOException $e) {
                return ['success' => false, 'message' => $e->getMessage()];
            }
            
            return ['success' => false, 'message' => 'Registration failed'];
        }
        
        public function isLoggedIn() {
            return isset($_SESSION['user_id']);
        }
        
        public function logout() {
            session_destroy();
            return true;
        }
        
        public function requireLogin() {
            if(!$this->isLoggedIn()) {
                header("Location: " . BASE_URL . "login.php");
                exit();
            }
        }
        
        public function requireRole($role) {
            $this->requireLogin();
            if($_SESSION['role'] != $role && $_SESSION['role'] != 'admin') {
                header("Location: " . BASE_URL . "dashboard.php");
                exit();
            }
        }
        
        public function getCurrentUser() {
            if($this->isLoggedIn()) {
                $stmt = $this->conn->prepare("SELECT * FROM users WHERE id = ?");
                $stmt->execute([$_SESSION['user_id']]);
                return $stmt->fetch(PDO::FETCH_ASSOC);
            }
            return null;
        }
    }
}
?>