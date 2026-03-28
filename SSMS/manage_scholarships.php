<?php
// manage_scholarships.php
require_once 'config.php';
requireRole('admin');

$conn = getConnection();

// Handle AJAX requests
if(isset($_POST['ajax_action'])) {
    header('Content-Type: application/json');
    $action = $_POST['ajax_action'];
    $response = ['success' => false, 'message' => ''];
    
    switch($action) {
        case 'add':
            $query = "INSERT INTO scholarships (title, description, amount, deadline, requirements, eligibility_criteria, created_by) 
                      VALUES (:title, :description, :amount, :deadline, :requirements, :eligibility_criteria, :created_by)";
            $stmt = $conn->prepare($query);
            try {
                $stmt->execute([
                    ':title' => $_POST['title'],
                    ':description' => $_POST['description'],
                    ':amount' => $_POST['amount'],
                    ':deadline' => $_POST['deadline'],
                    ':requirements' => $_POST['requirements'],
                    ':eligibility_criteria' => $_POST['eligibility_criteria'],
                    ':created_by' => $_SESSION['user_id']
                ]);
                $response['success'] = true;
                $response['message'] = 'Scholarship added successfully';
            } catch(PDOException $e) {
                $response['message'] = 'Failed to add scholarship';
            }
            break;
            
        case 'update':
            $query = "UPDATE scholarships SET title=:title, description=:description, amount=:amount, 
                      deadline=:deadline, requirements=:requirements, eligibility_criteria=:eligibility_criteria, 
                      status=:status WHERE id=:id";
            $stmt = $conn->prepare($query);
            try {
                $stmt->execute([
                    ':title' => $_POST['title'],
                    ':description' => $_POST['description'],
                    ':amount' => $_POST['amount'],
                    ':deadline' => $_POST['deadline'],
                    ':requirements' => $_POST['requirements'],
                    ':eligibility_criteria' => $_POST['eligibility_criteria'],
                    ':status' => $_POST['status'],
                    ':id' => $_POST['id']
                ]);
                $response['success'] = true;
                $response['message'] = 'Scholarship updated successfully';
            } catch(PDOException $e) {
                $response['message'] = 'Failed to update scholarship';
            }
            break;
            
        case 'delete':
            $id = $_POST['id'];
            $check = $conn->prepare("SELECT COUNT(*) FROM applications WHERE scholarship_id = ?");
            $check->execute([$id]);
            if($check->fetchColumn() > 0) {
                $response['message'] = 'Cannot delete scholarship with existing applications';
            } else {
                $query = "DELETE FROM scholarships WHERE id = :id";
                $stmt = $conn->prepare($query);
                try {
                    $stmt->execute([':id' => $id]);
                    $response['success'] = true;
                    $response['message'] = 'Scholarship deleted successfully';
                } catch(PDOException $e) {
                    $response['message'] = 'Failed to delete scholarship';
                }
            }
            break;
    }
    
    echo json_encode($response);
    exit();
}

$scholarships = $conn->query("
    SELECT s.*, COUNT(a.id) as application_count 
    FROM scholarships s 
    LEFT JOIN applications a ON s.id = a.scholarship_id 
    GROUP BY s.id 
    ORDER BY s.created_at DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Scholarships - <?php echo SCHOOL_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --scc-red: #8B0000;
            --scc-dark-red: #5a0000;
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
            <a class="nav-link text-white" href="dashboard.php">
                <i class="bi bi-speedometer2"></i> Dashboard
            </a>
            <a class="nav-link text-white active" href="manage_scholarships.php">
                <i class="bi bi-book"></i> Manage Scholarships
            </a>
            <a class="nav-link text-white" href="manage_users.php">
                <i class="bi bi-people"></i> Manage Users
            </a>
            <a class="nav-link text-white" href="view_applications.php">
                <i class="bi bi-file-text"></i> View Applications
            </a>
            <a class="nav-link text-white" href="reports.php">
                <i class="bi bi-graph-up"></i> Reports
            </a>
            <a class="nav-link text-white" href="logout.php">
                <i class="bi bi-box-arrow-right"></i> Logout
            </a>
        </nav>
    </div>
    
    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4>Manage Scholarships</h4>
            <button class="btn btn-danger" onclick="openAddModal()">
                <i class="bi bi-plus-circle"></i> Add New Scholarship
            </button>
        </div>
        
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table id="scholarshipsTable" class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Title</th>
                                <th>Amount</th>
                                <th>Deadline</th>
                                <th>Status</th>
                                <th>Applications</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($scholarships as $s): ?>
                            <tr id="row_<?php echo $s['id']; ?>">
                                <td><?php echo $s['id']; ?></td>
                                <td><?php echo htmlspecialchars($s['title']); ?></td>
                                <td>₱<?php echo number_format($s['amount'], 2); ?></td>
                                <td><?php echo formatDate($s['deadline']); ?></td>
                                <td><?php echo getStatusBadge($s['status']); ?></td>
                                <td><?php echo $s['application_count']; ?></td>
                                <td>
                                    <button class="btn btn-sm btn-danger" onclick='editScholarship(<?php echo json_encode($s); ?>)'>
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <button class="btn btn-sm btn-dark" onclick="deleteScholarship(<?php echo $s['id']; ?>)">
                                        <i class="bi bi-trash"></i>
                                    </button>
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
    <div class="modal fade" id="scholarshipModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title" id="modalTitle">Add New Scholarship</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="scholarshipForm">
                        <input type="hidden" id="form_action" name="ajax_action" value="add">
                        <input type="hidden" id="scholarship_id" name="id">
                        
                        <div class="mb-3">
                            <label class="form-label">Title</label>
                            <input type="text" class="form-control" id="title" name="title" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="3" required></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Amount (₱)</label>
                                <input type="number" class="form-control" id="amount" name="amount" step="0.01" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Deadline</label>
                                <input type="date" class="form-control" id="deadline" name="deadline" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Requirements</label>
                            <textarea class="form-control" id="requirements" name="requirements" rows="3" required></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Eligibility Criteria</label>
                            <textarea class="form-control" id="eligibility_criteria" name="eligibility_criteria" rows="3" required></textarea>
                        </div>
                        
                        <div class="mb-3" id="status_field" style="display: none;">
                            <label class="form-label">Status</label>
                            <select class="form-control" id="status" name="status">
                                <option value="open">Open</option>
                                <option value="closed">Closed</option>
                                <option value="pending">Pending</option>
                            </select>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-danger" onclick="saveScholarship()">Save</button>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#scholarshipsTable').DataTable();
        });
        
        function openAddModal() {
            $('#modalTitle').text('Add New Scholarship');
            $('#form_action').val('add');
            $('#scholarship_id').val('');
            $('#title').val('');
            $('#description').val('');
            $('#amount').val('');
            $('#deadline').val('');
            $('#requirements').val('');
            $('#eligibility_criteria').val('');
            $('#status_field').hide();
            $('#scholarshipModal').modal('show');
        }
        
        function editScholarship(scholarship) {
            $('#modalTitle').text('Edit Scholarship');
            $('#form_action').val('update');
            $('#scholarship_id').val(scholarship.id);
            $('#title').val(scholarship.title);
            $('#description').val(scholarship.description);
            $('#amount').val(scholarship.amount);
            $('#deadline').val(scholarship.deadline);
            $('#requirements').val(scholarship.requirements);
            $('#eligibility_criteria').val(scholarship.eligibility_criteria);
            $('#status').val(scholarship.status);
            $('#status_field').show();
            $('#scholarshipModal').modal('show');
        }
        
        function saveScholarship() {
            const formData = new FormData(document.getElementById('scholarshipForm'));
            
            $.ajax({
                url: 'manage_scholarships.php',
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                dataType: 'json',
                success: function(response) {
                    if(response.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Success',
                            text: response.message,
                            timer: 2000,
                            showConfirmButton: false
                        }).then(() => location.reload());
                    } else {
                        Swal.fire({ icon: 'error', title: 'Error', text: response.message });
                    }
                }
            });
        }
        
        function deleteScholarship(id) {
            Swal.fire({
                title: 'Are you sure?',
                text: "This action cannot be undone!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if(result.isConfirmed) {
                    $.ajax({
                        url: 'manage_scholarships.php',
                        type: 'POST',
                        data: { ajax_action: 'delete', id: id },
                        dataType: 'json',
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
    </script>
</body>
</html>