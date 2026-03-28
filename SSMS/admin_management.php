<?php
// admin_management.php
require_once 'config.php';
requireRole('admin');

$conn = getConnection();
$message = '';
$error = '';

// Handle admin creation
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_admin'])) {
    $username = sanitize($_POST['username']);
    $email = sanitize($_POST['email']);
    $password = $_POST['password'];
    $full_name = sanitize($_POST['full_name']);
    $first_name = sanitize($_POST['first_name']);
    $last_name = sanitize($_POST['last_name']);
    $role = sanitize($_POST['admin_role']);
    
    $errors = [];
    
    // Validation
    if(empty($username)) $errors[] = "Username is required";
    if(empty($email)) $errors[] = "Email is required";
    if(!validateEmail($email)) $errors[] = "Invalid email format";
    
    $password_errors = validatePassword($password);
    if(!empty($password_errors)) {
        $errors = array_merge($errors, $password_errors);
    }
    
    if(empty($errors)) {
        // Check if user exists
        $check = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $check->execute([$username, $email]);
        
        if($check->rowCount() > 0) {
            $error = "Username or email already exists";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            $query = "INSERT INTO users (username, email, password, full_name, first_name, last_name, role, status, email_verified) 
                      VALUES (:username, :email, :password, :full_name, :first_name, :last_name, :role, 'active', 1)";
            $stmt = $conn->prepare($query);
            
            if($stmt->execute([
                ':username' => $username,
                ':email' => $email,
                ':password' => $hashed_password,
                ':full_name' => $full_name,
                ':first_name' => $first_name,
                ':last_name' => $last_name,
                ':role' => $role
            ])) {
                $message = "Admin user created successfully!";
                
                // Log the action
                generateNotification($_SESSION['user_id'], 'Admin Created', 
                    "New admin account created: $username ($role)");
            } else {
                $error = "Failed to create admin user";
            }
        }
    } else {
        $error = implode("<br>", $errors);
    }
}

// Handle admin update
if(isset($_POST['update_admin'])) {
    $id = $_POST['admin_id'];
    $full_name = sanitize($_POST['full_name']);
    $role = sanitize($_POST['admin_role']);
    $status = sanitize($_POST['status']);
    
    $query = "UPDATE users SET full_name = :full_name, role = :role, status = :status WHERE id = :id AND role IN ('admin', 'reviewer')";
    $stmt = $conn->prepare($query);
    
    if($stmt->execute([':full_name' => $full_name, ':role' => $role, ':status' => $status, ':id' => $id])) {
        $message = "Admin user updated successfully!";
    } else {
        $error = "Failed to update admin user";
    }
}

// Handle admin deletion
if(isset($_GET['delete'])) {
    $id = $_GET['delete'];
    
    if($id == $_SESSION['user_id']) {
        $error = "You cannot delete your own account!";
    } else {
        $query = "DELETE FROM users WHERE id = :id AND role IN ('admin', 'reviewer')";
        $stmt = $conn->prepare($query);
        
        if($stmt->execute([':id' => $id])) {
            $message = "Admin user deleted successfully!";
        } else {
            $error = "Failed to delete admin user";
        }
    }
}

// Handle password reset for admin
if(isset($_POST['reset_password'])) {
    $id = $_POST['admin_id'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    if($new_password != $confirm_password) {
        $error = "Passwords do not match";
    } else {
        $password_errors = validatePassword($new_password);
        if(!empty($password_errors)) {
            $error = implode("<br>", $password_errors);
        } else {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $query = "UPDATE users SET password = :password WHERE id = :id";
            $stmt = $conn->prepare($query);
            
            if($stmt->execute([':password' => $hashed_password, ':id' => $id])) {
                $message = "Password reset successfully!";
            } else {
                $error = "Failed to reset password";
            }
        }
    }
}

// Get all admin and reviewer users
$admins = $conn->query("SELECT * FROM users WHERE role IN ('admin', 'reviewer') ORDER BY created_at DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Management - <?php echo SCHOOL_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --scc-red: #8B0000;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background: #f5f5f5;
        }
        
        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            height: 100vh;
            width: 280px;
            background: var(--scc-red);
            color: white;
            transition: all 0.3s;
            z-index: 1000;
        }
        
        .main-content {
            margin-left: 280px;
            padding: 20px;
        }
        
        .role-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
        }
        .role-admin { background: #dc3545; color: white; }
        .role-reviewer { background: #17a2b8; color: white; }
        
        @media (max-width: 768px) {
            .sidebar {
                margin-left: -280px;
            }
            .main-content {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="p-4 text-center">
            <i class="bi bi-mortarboard-fill fs-1"></i>
            <h5 class="mt-2">SCC-SMS</h5>
            <p>Admin Panel</p>
        </div>
        <nav class="nav flex-column px-3">
            <a class="nav-link text-white" href="dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a>
            <a class="nav-link text-white" href="manage_scholarships.php"><i class="bi bi-book"></i> Manage Scholarships</a>
            <a class="nav-link text-white" href="manage_users.php"><i class="bi bi-people"></i> Manage Students</a>
            <a class="nav-link text-white active" href="admin_management.php"><i class="bi bi-shield-lock"></i> Admin Management</a>
            <a class="nav-link text-white" href="view_applications.php"><i class="bi bi-file-text"></i> View Applications</a>
            <a class="nav-link text-white" href="reports.php"><i class="bi bi-graph-up"></i> Reports</a>
            <a class="nav-link text-white" href="logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a>
        </nav>
    </div>
    
    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4>Admin & Staff Management</h4>
            <button class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#addAdminModal">
                <i class="bi bi-plus-circle"></i> Add New Admin/Staff
            </button>
        </div>
        
        <?php if($message): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i>
                <?php echo $message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0">System Administrators and Staff</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table id="adminsTable" class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Username</th>
                                <th>Full Name</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($admins as $admin): ?>
                            <tr>
                                <td><?php echo $admin['id']; ?></td>
                                <td><?php echo htmlspecialchars($admin['username']); ?></td>
                                <td><?php echo htmlspecialchars($admin['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($admin['email']); ?></td>
                                <td>
                                    <span class="role-badge role-<?php echo $admin['role']; ?>">
                                        <?php echo ucfirst($admin['role']); ?>
                                    </span>
                                </td>
                                <td><?php echo getStatusBadge($admin['status']); ?></td>
                                <td><?php echo formatDate($admin['created_at']); ?></td>
                                <td>
                                    <button class="btn btn-sm btn-danger" onclick="editAdmin(<?php echo htmlspecialchars(json_encode($admin)); ?>)">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <button class="btn btn-sm btn-warning" onclick="resetAdminPassword(<?php echo $admin['id']; ?>, '<?php echo htmlspecialchars($admin['full_name']); ?>')">
                                        <i class="bi bi-key"></i>
                                    </button>
                                    <?php if($admin['id'] != $_SESSION['user_id']): ?>
                                    <a href="?delete=<?php echo $admin['id']; ?>" class="btn btn-sm btn-dark" onclick="return confirm('Are you sure you want to delete this admin? This action cannot be undone!')">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <!-- Info Card -->
        <div class="alert alert-info mt-4">
            <i class="bi bi-info-circle-fill me-2"></i>
            <strong>Admin Credentials:</strong><br>
            <strong>Admin 1:</strong> Username: admin | Password: Admin@123<br>
            <strong>Admin 2:</strong> Username: admin2 | Password: Admin@123<br>
            <strong>Registrar:</strong> Username: registrar | Password: Admin@123<br>
            <strong>Finance Officer:</strong> Username: finance | Password: Admin@123<br>
            <strong>Scholarship Coordinator:</strong> Username: scholarship | Password: Admin@123
        </div>
    </div>
    
    <!-- Add Admin Modal -->
    <div class="modal fade" id="addAdminModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">Add New Admin/Staff</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label required-field">Username</label>
                            <input type="text" class="form-control" name="username" required>
                            <small class="text-muted">4+ characters, letters and numbers only</small>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label required-field">Email Address</label>
                            <input type="email" class="form-control" name="email" required>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label required-field">First Name</label>
                                <input type="text" class="form-control" name="first_name" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label required-field">Last Name</label>
                                <input type="text" class="form-control" name="last_name" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label required-field">Full Name</label>
                            <input type="text" class="form-control" name="full_name" id="full_name" readonly>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label required-field">Role</label>
                            <select class="form-select" name="admin_role" required>
                                <option value="admin">Administrator</option>
                                <option value="reviewer">Reviewer</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label required-field">Password</label>
                            <input type="password" class="form-control" name="password" id="new_password" required>
                            <div class="password-requirements mt-2" id="passwordRequirements">
                                <ul class="small">
                                    <li id="req-length">At least 8 characters</li>
                                    <li id="req-upper">At least one uppercase letter</li>
                                    <li id="req-lower">At least one lowercase letter</li>
                                    <li id="req-number">At least one number</li>
                                    <li id="req-special">At least one special character (!@#$%^&*)</li>
                                </ul>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label required-field">Confirm Password</label>
                            <input type="password" class="form-control" name="confirm_password" id="confirm_password" required>
                            <div id="passwordMatch" class="text-muted small mt-1"></div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_admin" class="btn btn-danger">Create Admin</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Edit Admin Modal -->
    <div class="modal fade" id="editAdminModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">Edit Admin/Staff</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="admin_id" id="edit_admin_id">
                        <div class="mb-3">
                            <label class="form-label">Username</label>
                            <input type="text" class="form-control" id="edit_username" disabled>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" id="edit_email" disabled>
                        </div>
                        <div class="mb-3">
                            <label class="form-label required-field">Full Name</label>
                            <input type="text" class="form-control" name="full_name" id="edit_full_name" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label required-field">Role</label>
                            <select class="form-select" name="admin_role" id="edit_role" required>
                                <option value="admin">Administrator</option>
                                <option value="reviewer">Reviewer</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label required-field">Status</label>
                            <select class="form-select" name="status" id="edit_status" required>
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="update_admin" class="btn btn-danger">Update Admin</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Reset Password Modal -->
    <div class="modal fade" id="resetPasswordModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-warning">
                    <h5 class="modal-title">Reset Password</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="admin_id" id="reset_admin_id">
                        <p>Resetting password for: <strong id="reset_admin_name"></strong></p>
                        <div class="mb-3">
                            <label class="form-label">New Password</label>
                            <input type="password" class="form-control" name="new_password" id="reset_password" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Confirm New Password</label>
                            <input type="password" class="form-control" name="confirm_password" id="reset_confirm_password" required>
                            <div id="resetPasswordMatch" class="text-muted small mt-1"></div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="reset_password" class="btn btn-warning">Reset Password</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#adminsTable').DataTable({
                order: [[0, 'desc']],
                pageLength: 10
            });
            
            // Auto-generate full name
            $('input[name="first_name"], input[name="last_name"]').on('input', function() {
                var firstName = $('input[name="first_name"]').val();
                var lastName = $('input[name="last_name"]').val();
                $('#full_name').val(firstName + ' ' + lastName);
            });
        });
        
        // Password validation for add admin
        const newPassword = document.getElementById('new_password');
        const confirmPassword = document.getElementById('confirm_password');
        const matchDiv = document.getElementById('passwordMatch');
        
        function validateNewPassword() {
            if(newPassword) {
                const val = newPassword.value;
                document.getElementById('req-length')?.classList.toggle('valid', val.length >= 8);
                document.getElementById('req-upper')?.classList.toggle('valid', /[A-Z]/.test(val));
                document.getElementById('req-lower')?.classList.toggle('valid', /[a-z]/.test(val));
                document.getElementById('req-number')?.classList.toggle('valid', /[0-9]/.test(val));
                document.getElementById('req-special')?.classList.toggle('valid', /[!@#$%^&*(),.?":{}|<>]/.test(val));
            }
        }
        
        function checkMatch() {
            if(confirmPassword && confirmPassword.value === newPassword.value && confirmPassword.value !== '') {
                matchDiv.innerHTML = '<i class="bi bi-check-circle-fill text-success"></i> Passwords match';
                matchDiv.className = 'text-success small mt-1';
            } else if(confirmPassword && confirmPassword.value !== '') {
                matchDiv.innerHTML = '<i class="bi bi-x-circle-fill text-danger"></i> Passwords do not match';
                matchDiv.className = 'text-danger small mt-1';
            } else if(matchDiv) {
                matchDiv.innerHTML = '';
            }
        }
        
        if(newPassword) newPassword.addEventListener('input', validateNewPassword);
        if(confirmPassword) confirmPassword.addEventListener('input', checkMatch);
        
        function editAdmin(admin) {
            document.getElementById('edit_admin_id').value = admin.id;
            document.getElementById('edit_username').value = admin.username;
            document.getElementById('edit_email').value = admin.email;
            document.getElementById('edit_full_name').value = admin.full_name;
            document.getElementById('edit_role').value = admin.role;
            document.getElementById('edit_status').value = admin.status;
            new bootstrap.Modal(document.getElementById('editAdminModal')).show();
        }
        
        function resetAdminPassword(id, name) {
            document.getElementById('reset_admin_id').value = id;
            document.getElementById('reset_admin_name').innerHTML = name;
            document.getElementById('reset_password').value = '';
            document.getElementById('reset_confirm_password').value = '';
            new bootstrap.Modal(document.getElementById('resetPasswordModal')).show();
        }
        
        // Reset password validation
        const resetPass = document.getElementById('reset_password');
        const resetConfirm = document.getElementById('reset_confirm_password');
        const resetMatchDiv = document.getElementById('resetPasswordMatch');
        
        function checkResetMatch() {
            if(resetConfirm && resetConfirm.value === resetPass.value && resetConfirm.value !== '') {
                resetMatchDiv.innerHTML = '<i class="bi bi-check-circle-fill text-success"></i> Passwords match';
                resetMatchDiv.className = 'text-success small mt-1';
            } else if(resetConfirm && resetConfirm.value !== '') {
                resetMatchDiv.innerHTML = '<i class="bi bi-x-circle-fill text-danger"></i> Passwords do not match';
                resetMatchDiv.className = 'text-danger small mt-1';
            } else if(resetMatchDiv) {
                resetMatchDiv.innerHTML = '';
            }
        }
        
        if(resetPass) resetPass.addEventListener('input', checkResetMatch);
        if(resetConfirm) resetConfirm.addEventListener('input', checkResetMatch);
    </script>
</body>
</html>