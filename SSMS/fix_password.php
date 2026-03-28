<?php
// fix_password.php - Run this to fix password hashes for existing users
// Place this file in your root directory, access it once, then delete it

require_once 'config.php';

echo "<h2>Fixing Password Hashes</h2>";

try {
    $conn = getConnection();
    
    // Get all users
    $users = $conn->query("SELECT id, username, password FROM users");
    
    echo "<table border='1' cellpadding='5' cellspacing='0' style='border-collapse: collapse;'>";
    echo "<tr style='background: #8B0000; color: white;'><th>ID</th><th>Username</th><th>Old Hash</th><th>New Hash</th><th>Status</th></tr>";
    
    while($user = $users->fetch(PDO::FETCH_ASSOC)) {
        $old_hash = $user['password'];
        
        // Check if password needs to be updated
        // For admin users, set to Admin@123
        // For reviewer users, set to Reviewer@123
        $stmt = $conn->prepare("SELECT role FROM users WHERE id = ?");
        $stmt->execute([$user['id']]);
        $role_data = $stmt->fetch();
        $role = $role_data['role'];
        
        if($role == 'admin') {
            $new_password = 'Admin@123';
        } elseif($role == 'reviewer') {
            $new_password = 'Reviewer@123';
        } else {
            $new_password = 'Student@123';
        }
        
        $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
        
        // Update password
        $update = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        if($update->execute([$new_hash, $user['id']])) {
            echo "<tr>";
            echo "<td>{$user['id']}</td>";
            echo "<td>{$user['username']}</td>";
            echo "<td>" . substr($old_hash, 0, 30) . "...</td>";
            echo "<td>" . substr($new_hash, 0, 30) . "...</td>";
            echo "<td style='color: green;'>✓ Updated</td>";
            echo "</tr>";
        } else {
            echo "<tr>";
            echo "<td>{$user['id']}</td>";
            echo "<td>{$user['username']}</td>";
            echo "<td colspan='2'>Failed to update</td>";
            echo "<td style='color: red;'>✗ Error</td>";
            echo "</tr>";
        }
    }
    echo "</table>";
    
    echo "<br><hr>";
    echo "<h3>Updated Login Information:</h3>";
    echo "<ul>";
    echo "<li><strong>Admin Accounts:</strong> username: admin, admin2, registrar, finance, scholarship | password: <strong style='color: #8B0000;'>Admin@123</strong></li>";
    echo "<li><strong>Reviewer Accounts:</strong> username: reviewer1, reviewer2 | password: <strong style='color: #8B0000;'>Reviewer@123</strong></li>";
    echo "<li><strong>Student Accounts:</strong> After registration, default password is what they set during registration</li>";
    echo "</ul>";
    echo "<p><a href='login.php' class='btn btn-primary'>Go to Login Page</a></p>";
    
} catch(PDOException $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>