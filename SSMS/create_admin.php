<?php
// create_admin.php - Run this file once to create admin users
// Place this file in your root directory, access it once, then delete it

require_once 'config.php';

echo "<h2>Creating Admin Users</h2>";

try {
    $conn = getConnection();
    
    // Admin users to create
    $admins = [
        [
            'username' => 'admin',
            'email' => 'admin@scc.edu.ph',
            'password' => 'Admin@123',
            'full_name' => 'System Administrator',
            'first_name' => 'Admin',
            'last_name' => 'User',
            'role' => 'admin'
        ],
        [
            'username' => 'admin2',
            'email' => 'admin2@scc.edu.ph',
            'password' => 'Admin@123',
            'full_name' => 'Assistant Administrator',
            'first_name' => 'Assistant',
            'last_name' => 'Admin',
            'role' => 'admin'
        ],
        [
            'username' => 'registrar',
            'email' => 'registrar@scc.edu.ph',
            'password' => 'Admin@123',
            'full_name' => 'Registrar Office',
            'first_name' => 'Registrar',
            'last_name' => 'Office',
            'role' => 'admin'
        ],
        [
            'username' => 'finance',
            'email' => 'finance@scc.edu.ph',
            'password' => 'Admin@123',
            'full_name' => 'Finance Officer',
            'first_name' => 'Finance',
            'last_name' => 'Officer',
            'role' => 'admin'
        ],
        [
            'username' => 'scholarship',
            'email' => 'scholarship@scc.edu.ph',
            'password' => 'Admin@123',
            'full_name' => 'Scholarship Coordinator',
            'first_name' => 'Scholarship',
            'last_name' => 'Coordinator',
            'role' => 'admin'
        ],
        [
            'username' => 'reviewer1',
            'email' => 'reviewer1@scc.edu.ph',
            'password' => 'Reviewer@123',
            'full_name' => 'Reviewer One',
            'first_name' => 'Reviewer',
            'last_name' => 'One',
            'role' => 'reviewer'
        ],
        [
            'username' => 'reviewer2',
            'email' => 'reviewer2@scc.edu.ph',
            'password' => 'Reviewer@123',
            'full_name' => 'Reviewer Two',
            'first_name' => 'Reviewer',
            'last_name' => 'Two',
            'role' => 'reviewer'
        ]
    ];
    
    foreach($admins as $admin) {
        // Check if user already exists
        $check = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $check->execute([$admin['username'], $admin['email']]);
        
        if($check->rowCount() > 0) {
            echo "<p style='color: orange;'>User {$admin['username']} already exists. Updating...</p>";
            
            // Update existing user
            $hashed_password = password_hash($admin['password'], PASSWORD_DEFAULT);
            $update = $conn->prepare("UPDATE users SET password = ?, full_name = ?, role = ?, status = 'active', email_verified = 1 WHERE username = ?");
            $update->execute([$hashed_password, $admin['full_name'], $admin['role'], $admin['username']]);
            
            echo "<p style='color: green;'>✓ Updated: {$admin['username']}</p>";
        } else {
            // Create new user
            $hashed_password = password_hash($admin['password'], PASSWORD_DEFAULT);
            
            $query = "INSERT INTO users (username, email, password, full_name, first_name, last_name, role, status, email_verified) 
                      VALUES (:username, :email, :password, :full_name, :first_name, :last_name, :role, 'active', 1)";
            $stmt = $conn->prepare($query);
            
            if($stmt->execute([
                ':username' => $admin['username'],
                ':email' => $admin['email'],
                ':password' => $hashed_password,
                ':full_name' => $admin['full_name'],
                ':first_name' => $admin['first_name'],
                ':last_name' => $admin['last_name'],
                ':role' => $admin['role']
            ])) {
                echo "<p style='color: green;'>✓ Created: {$admin['username']} (Password: {$admin['password']})</p>";
            } else {
                echo "<p style='color: red;'>✗ Failed to create: {$admin['username']}</p>";
            }
        }
    }
    
    // Display all users for verification
    echo "<h3>Current Users in Database:</h3>";
    $users = $conn->query("SELECT id, username, email, role, status FROM users ORDER BY id");
    echo "<table border='1' cellpadding='5' cellspacing='0' style='border-collapse: collapse;'>";
    echo "<tr style='background: #8B0000; color: white;'><th>ID</th><th>Username</th><th>Email</th><th>Role</th><th>Status</th></tr>";
    while($user = $users->fetch(PDO::FETCH_ASSOC)) {
        echo "<tr>";
        echo "<td>{$user['id']}</td>";
        echo "<td>{$user['username']}</td>";
        echo "<td>{$user['email']}</td>";
        echo "<td>{$user['role']}</td>";
        echo "<td>{$user['status']}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<br><hr>";
    echo "<h3>Login Information:</h3>";
    echo "<ul>";
    echo "<li><strong>Admin Accounts:</strong> username: admin, admin2, registrar, finance, scholarship | password: Admin@123</li>";
    echo "<li><strong>Reviewer Accounts:</strong> username: reviewer1, reviewer2 | password: Reviewer@123</li>";
    echo "<li><a href='login.php' class='btn btn-primary'>Go to Login Page</a></li>";
    echo "</ul>";
    
} catch(PDOException $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>