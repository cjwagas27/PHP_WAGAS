<?php
// manage_users.php
require_once 'config.php';
requireRole('admin');

$conn = getConnection();

if(isset($_POST['ajax_action'])) {
    header('Content-Type: application/json');
    $action = $_POST['ajax_action'];
    $response = ['success' => false, 'message' => ''];
    
    switch($action) {
        case 'add':
            $check = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
            $check->execute([$_POST['username'], $_POST['email']]);
            if($check->rowCount() > 0) {
                $response['message'] = 'Username or email already exists';
            } else {
                $student_id = generateStudentId();
                $query = "INSERT INTO users (student_id, username, email, password, full_name, first_name, last_name, role, status) 
                          VALUES (:student_id, :username, :email, :password, :full_name, :first_name, :last_name, :role, :status)";
                $stmt = $conn->prepare($query);
                $hashed_password = password_hash($_POST['password'], PASSWORD_DEFAULT);
                
                if($stmt->execute([
                    ':student_id' => $student_id,
                    ':username' => $_POST['username'],
                    ':email' => $_POST['email'],
                    ':password' => $hashed_password,
                    ':full_name' => $_POST['full_name'],
                    ':first_name' => explode(' ', $_POST['full_name'])[0],
                    ':last_name' => explode(' ', $_POST['full_name'])[1] ?? '',
                    ':role' => $_POST['role'],
                    ':status' => $_POST['status']
                ])) {
                    $response['success'] = true;
                    $response['message'] = 'User added successfully. Student ID: ' . $student_id;
                } else {
                    $response['message'] = 'Failed to add user';
                }
            }
            break;
            
        case 'update':
            $query = "UPDATE users SET full_name=:full_name, role=:role, status=:status WHERE id=:id";
            $stmt = $conn->prepare($query);
            if($stmt->execute([
                ':full_name' => $_POST['full_name'],
                ':role' => $_POST['role'],
                ':status' => $_POST['status'],
                ':id' => $_POST['id']
            ])) {
                $response['success'] = true;
                $response['message'] = 'User updated successfully';
            } else {
                $response['message'] = 'Failed to update user';
            }
            break;
            
        case 'delete':
            $id = $_POST['id'];
            if($id == $_SESSION['user_id']) {
                $response['message'] = 'Cannot delete your own account';
            } else {
                $query = "DELETE FROM users WHERE id = :id";
                $stmt = $conn->prepare($query);
                if($stmt->execute([':id' => $id])) {
                    $response['success'] = true;
                    $response['message'] = 'User deleted successfully';
                } else {
                    $response['message'] = 'Failed to delete user';
                }
            }
            break;
            
        case 'reset_password':
            $id = $_POST['id'];
            $new_password = password_hash('password123', PASSWORD_DEFAULT);
            $query = "UPDATE users SET password = :password WHERE id = :id";
            $stmt = $conn->prepare($query);
            if($stmt->execute([':password' => $new_password, ':id' => $id])) {
                $response['success'] = true;
                $response['message'] = 'Password reset to: password123';
            } else {
                $response['message'] = 'Failed to reset password';
            }
            break;
    }
    
    echo json_encode($response);
    exit();
}

$users = $conn->query("SELECT * FROM users ORDER BY created_at DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - <?php echo SCHOOL_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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
        .role-student { background: #28a745; color: white; }
        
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
            <a class="nav-link text-white active" href="manage_users.php"><i class="bi bi-people"></i> Manage Users</a>
            <a class="nav-link text-white" href="view_applications.php"><i class="bi bi-file-text"></i> View Applications</a>
            <a class="nav-link text-white" href="reports.php"><i class="bi bi-graph-up"></i> Reports</a>
            <a class="nav-link text-white" href="logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a>
        </nav>
    </div>
    
    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4>Manage Users</h4>
            <button class="btn btn-danger" onclick="openAddModal()"><i class="bi bi-plus-circle"></i> Add New User</button>
        </div>
        
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table id="usersTable" class="table table-hover">
                        <thead>
                            <tr><th>ID</th><th>Student ID</th><th>Username</th><th>Full Name</th><th>Email</th><th>Role</th><th>Status</th><th>Actions</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach($users as $user): ?>
                            <tr id="row_<?php echo $user['id']; ?>">
                                <td><?php echo $user['id']; ?></td>
                                <td><?php echo $user['student_id'] ?: 'N/A'; ?></td>
                                <td><?php echo htmlspecialchars($user['username']); ?></td>
                                <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td><span class="role-badge role-<?php echo $user['role']; ?>"><?php echo ucfirst($user['role']); ?></span></td>
                                <td><?php echo getStatusBadge($user['status']); ?></td>
                                <td>
                                    <button class="btn btn-sm btn-danger" onclick='editUser(<?php echo json_encode($user); ?>)'><i class="bi bi-pencil"></i></button>
                                    <button class="btn btn-sm btn-warning" onclick="resetPassword(<?php echo $user['id']; ?>)"><i class="bi bi-key"></i></button>
                                    <?php if($user['id'] != $_SESSION['user_id']): ?>
                                    <button class="btn btn-sm btn-dark" onclick="deleteUser(<?php echo $user['id']; ?>)"><i class="bi bi-trash"></i></button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal -->
    <div class="modal fade" id="userModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title" id="modalTitle">Add New User</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="userForm">
                        <input type="hidden" id="form_action" name="ajax_action" value="add">
                        <input type="hidden" id="user_id" name="id">
                        <div class="mb-3"><label class="form-label">Username</label><input type="text" class="form-control" id="username" name="username" required></div>
                        <div class="mb-3"><label class="form-label">Full Name</label><input type="text" class="form-control" id="full_name" name="full_name" required></div>
                        <div class="mb-3"><label class="form-label">Email</label><input type="email" class="form-control" id="email" name="email" required></div>
                        <div class="mb-3" id="password_field"><label class="form-label">Password</label><input type="password" class="form-control" id="password" name="password"></div>
                        <div class="mb-3"><label class="form-label">Role</label><select class="form-control" id="role" name="role" required><option value="student">Student</option><option value="reviewer">Reviewer</option><option value="admin">Admin</option></select></div>
                        <div class="mb-3"><label class="form-label">Status</label><select class="form-control" id="status" name="status" required><option value="active">Active</option><option value="inactive">Inactive</option><option value="pending">Pending</option></select></div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-danger" onclick="saveUser()">Save</button>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
    <script>
        $(document).ready(function() { $('#usersTable').DataTable({ order: [[0, 'desc']] }); });
        
        function openAddModal() {
            $('#modalTitle').text('Add New User');
            $('#form_action').val('add');
            $('#user_id').val('');
            $('#username').val('');
            $('#full_name').val('');
            $('#email').val('');
            $('#password').val('').prop('required', true);
            $('#role').val('student');
            $('#status').val('active');
            $('#userModal').modal('show');
        }
        
        function editUser(user) {
            $('#modalTitle').text('Edit User');
            $('#form_action').val('update');
            $('#user_id').val(user.id);
            $('#username').val(user.username);
            $('#full_name').val(user.full_name);
            $('#email').val(user.email);
            $('#password').val('').prop('required', false);
            $('#role').val(user.role);
            $('#status').val(user.status);
            $('#userModal').modal('show');
        }
        
        function saveUser() {
            const formData = new FormData(document.getElementById('userForm'));
            $.ajax({
                url: 'manage_users.php', type: 'POST', data: formData, processData: false, contentType: false, dataType: 'json',
                success: function(response) {
                    if(response.success) {
                        Swal.fire({ icon: 'success', title: 'Success', text: response.message, timer: 2000, showConfirmButton: false })
                            .then(() => location.reload());
                    } else {
                        Swal.fire({ icon: 'error', title: 'Error', text: response.message });
                    }
                }
            });
        }
        
        function deleteUser(id) {
            Swal.fire({
                title: 'Are you sure?', text: "This action cannot be undone!", icon: 'warning',
                showCancelButton: true, confirmButtonColor: '#d33', confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if(result.isConfirmed) {
                    $.ajax({
                        url: 'manage_users.php', type: 'POST', data: { ajax_action: 'delete', id: id }, dataType: 'json',
                        success: function(response) {
                            if(response.success) {
                                Swal.fire({ icon: 'success', title: 'Deleted!', text: response.message, timer: 1500, showConfirmButton: false })
                                    .then(() => location.reload());
                            } else {
                                Swal.fire({ icon: 'error', title: 'Error', text: response.message });
                            }
                        }
                    });
                }
            });
        }
        
        function resetPassword(id) {
            Swal.fire({
                title: 'Reset Password?', text: "Password will be reset to: password123", icon: 'question',
                showCancelButton: true, confirmButtonText: 'Yes, reset it!'
            }).then((result) => {
                if(result.isConfirmed) {
                    $.ajax({
                        url: 'manage_users.php', type: 'POST', data: { ajax_action: 'reset_password', id: id }, dataType: 'json',
                        success: function(response) {
                            if(response.success) {
                                Swal.fire({ icon: 'success', title: 'Password Reset', text: response.message, timer: 2000, showConfirmButton: false });
                            } else {
                                Swal.fire({ icon: 'error', title: 'Error', text: response.message });
                            }
                        }
                    });
                }
            });
        }
    </script>
</body>
</html>