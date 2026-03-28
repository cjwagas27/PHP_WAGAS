<?php
// my_applications.php
require_once 'config.php';
requireRole('student');

$conn = getConnection();
$user_id = $_SESSION['user_id'];

$stmt = $conn->prepare("
    SELECT a.*, s.title as scholarship_title, s.amount, s.deadline
    FROM applications a 
    JOIN scholarships s ON a.scholarship_id = s.id 
    WHERE a.student_id = ? 
    ORDER BY a.application_date DESC
");
$stmt->execute([$user_id]);
$applications = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Applications - <?php echo SCHOOL_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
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
            <p>Welcome, <?php echo $_SESSION['full_name']; ?></p>
        </div>
        <nav class="nav flex-column px-3">
            <a class="nav-link text-white" href="dashboard.php">
                <i class="bi bi-speedometer2"></i> Dashboard
            </a>
            <a class="nav-link text-white" href="apply_scholarship.php">
                <i class="bi bi-plus-circle"></i> Apply Scholarship
            </a>
            <a class="nav-link text-white active" href="my_applications.php">
                <i class="bi bi-files"></i> My Applications
            </a>
            <a class="nav-link text-white" href="profile.php">
                <i class="bi bi-person"></i> My Profile
            </a>
            <a class="nav-link text-white" href="logout.php">
                <i class="bi bi-box-arrow-right"></i> Logout
            </a>
        </nav>
    </div>
    
    <div class="main-content">
        <h4 class="mb-4">My Applications</h4>
        
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table id="applicationsTable" class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>Scholarship</th>
                                <th>Amount</th>
                                <th>Application Date</th>
                                <th>Deadline</th>
                                <th>Status</th>
                                <th>GPA</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($applications as $app): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($app['scholarship_title']); ?></td>
                                <td>₱<?php echo number_format($app['amount'], 2); ?></td>
                                <td><?php echo formatDate($app['application_date']); ?></td>
                                <td><?php echo formatDate($app['deadline']); ?></td>
                                <td><?php echo getStatusBadge($app['status']); ?></td>
                                <td><?php echo $app['gpa'] ?: 'N/A'; ?></td>
                                <td>
                                    <button class="btn btn-sm btn-danger" onclick="viewApplication(<?php echo $app['id']; ?>)">
                                        <i class="bi bi-eye"></i> View
                                    </button>
                                    <?php if($app['status'] == 'approved'): ?>
                                        <a href="download_certificate.php?id=<?php echo $app['id']; ?>" class="btn btn-sm btn-success">
                                            <i class="bi bi-download"></i> Certificate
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
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#applicationsTable').DataTable({
                order: [[2, 'desc']],
                pageLength: 10
            });
        });
        
        function viewApplication(id) {
            window.location.href = 'view_application.php?id=' + id;
        }
    </script>
</body>
</html>