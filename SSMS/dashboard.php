<?php
// dashboard.php
require_once 'config.php';
requireLogin();

$conn = getConnection();
$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

// Get user details
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Get academic info
$stmt = $conn->prepare("SELECT * FROM academic_info WHERE user_id = ?");
$stmt->execute([$user_id]);
$academic = $stmt->fetch();

// Get statistics based on role
if($role == 'admin') {
    $stats = [
        'total_students' => $conn->query("SELECT COUNT(*) FROM users WHERE role='student'")->fetchColumn(),
        'total_scholarships' => $conn->query("SELECT COUNT(*) FROM scholarships")->fetchColumn(),
        'total_applications' => $conn->query("SELECT COUNT(*) FROM applications")->fetchColumn(),
        'pending_applications' => $conn->query("SELECT COUNT(*) FROM applications WHERE status='pending'")->fetchColumn()
    ];
} elseif($role == 'student') {
    $stmt = $conn->prepare("SELECT COUNT(*) FROM applications WHERE student_id = ?");
    $stmt->execute([$user_id]);
    $my_apps = $stmt->fetchColumn();
    
    $stmt = $conn->prepare("SELECT COUNT(*) FROM applications WHERE student_id = ? AND status='approved'");
    $stmt->execute([$user_id]);
    $approved = $stmt->fetchColumn();
    
    $available = $conn->query("SELECT COUNT(*) FROM scholarships WHERE status='open'")->fetchColumn();
    
    $stats = [
        'my_applications' => $my_apps,
        'approved' => $approved,
        'available' => $available,
        'student_id' => $user['student_id']
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo SCHOOL_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --scc-red: #8B0000;
            --scc-dark-red: #5a0000;
            --scc-grey: #4a4a4a;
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
        
        .sidebar-header {
            padding: 25px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.2);
        }
        
        .sidebar-menu {
            padding: 20px 0;
        }
        
        .sidebar-menu .nav-link {
            color: rgba(255,255,255,0.9);
            padding: 12px 25px;
            margin: 5px 0;
            transition: all 0.3s;
        }
        
        .sidebar-menu .nav-link:hover,
        .sidebar-menu .nav-link.active {
            background: var(--scc-dark-red);
            color: white;
        }
        
        .sidebar-menu .nav-link i {
            margin-right: 10px;
            width: 20px;
        }
        
        .main-content {
            margin-left: 280px;
            padding: 20px;
        }
        
        .top-navbar {
            background: white;
            padding: 15px 20px;
            border-radius: 10px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: transform 0.3s;
            border-left: 4px solid var(--scc-red);
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .welcome-card {
            background: linear-gradient(135deg, var(--scc-red), var(--scc-dark-red));
            color: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 20px;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                margin-left: -280px;
            }
            .sidebar.active {
                margin-left: 0;
            }
            .main-content {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-header">
            <i class="bi bi-mortarboard-fill fs-1"></i>
            <h5 class="mt-2">SCC-SMS</h5>
            <p class="small mb-0"><?php echo $user['student_id'] ?: $role; ?></p>
        </div>
        <div class="sidebar-menu">
            <nav class="nav flex-column">
                <a class="nav-link active" href="dashboard.php">
                    <i class="bi bi-speedometer2"></i> Dashboard
                </a>
                <?php if($role == 'admin'): ?>
                    <a class="nav-link" href="manage_scholarships.php">
                        <i class="bi bi-book"></i> Manage Scholarships
                    </a>
                    <a class="nav-link" href="manage_users.php">
                        <i class="bi bi-people"></i> Manage Users
                    </a>
                    <a class="nav-link" href="view_applications.php">
                        <i class="bi bi-file-text"></i> View Applications
                    </a>
                    <a class="nav-link" href="reports.php">
                        <i class="bi bi-graph-up"></i> Reports
                    </a>
                <?php elseif($role == 'student'): ?>
                    <a class="nav-link" href="apply_scholarship.php">
                        <i class="bi bi-plus-circle"></i> Apply Scholarship
                    </a>
                    <a class="nav-link" href="my_applications.php">
                        <i class="bi bi-files"></i> My Applications
                    </a>
                    <a class="nav-link" href="profile.php">
                        <i class="bi bi-person"></i> My Profile
                    </a>
                <?php endif; ?>
                <a class="nav-link" href="logout.php">
                    <i class="bi bi-box-arrow-right"></i> Logout
                </a>
            </nav>
        </div>
    </div>
    
    <div class="main-content">
        <div class="top-navbar d-flex justify-content-between align-items-center">
            <button class="btn btn-link d-md-none" id="sidebarToggle">
                <i class="bi bi-list fs-4"></i>
            </button>
            <h5 class="mb-0">Welcome, <?php echo $user['first_name']; ?>!</h5>
            <div class="dropdown">
                <a href="#" class="text-dark text-decoration-none" data-bs-toggle="dropdown">
                    <i class="bi bi-person-circle fs-4"></i>
                </a>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="profile.php"><i class="bi bi-person"></i> Profile</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
                </ul>
            </div>
        </div>
        
        <div class="welcome-card">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h2><?php echo $user['full_name']; ?></h2>
                    <p class="mb-0"><?php echo $academic ? $academic['course'] . ' - ' . $academic['year_level'] : 'Welcome to SCC Scholarship System'; ?></p>
                    <?php if($user['student_id']): ?>
                        <p class="mb-0"><small>Student ID: <?php echo $user['student_id']; ?></small></p>
                    <?php endif; ?>
                </div>
                <div class="col-md-4 text-end">
                    <i class="bi bi-mortarboard-fill fs-1"></i>
                </div>
            </div>
        </div>
        
        <div class="row g-4 mb-4">
            <?php if($role == 'admin'): ?>
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="d-flex justify-content-between">
                            <div>
                                <p class="text-muted mb-1">Total Students</p>
                                <h3><?php echo $stats['total_students']; ?></h3>
                            </div>
                            <i class="bi bi-people fs-1 text-danger"></i>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="d-flex justify-content-between">
                            <div>
                                <p class="text-muted mb-1">Scholarships</p>
                                <h3><?php echo $stats['total_scholarships']; ?></h3>
                            </div>
                            <i class="bi bi-award fs-1 text-danger"></i>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="d-flex justify-content-between">
                            <div>
                                <p class="text-muted mb-1">Applications</p>
                                <h3><?php echo $stats['total_applications']; ?></h3>
                            </div>
                            <i class="bi bi-file-text fs-1 text-danger"></i>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="d-flex justify-content-between">
                            <div>
                                <p class="text-muted mb-1">Pending Review</p>
                                <h3><?php echo $stats['pending_applications']; ?></h3>
                            </div>
                            <i class="bi bi-clock-history fs-1 text-danger"></i>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="col-md-4">
                    <div class="stat-card">
                        <div class="d-flex justify-content-between">
                            <div>
                                <p class="text-muted mb-1">My Applications</p>
                                <h3><?php echo $stats['my_applications']; ?></h3>
                            </div>
                            <i class="bi bi-files fs-1 text-danger"></i>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-card">
                        <div class="d-flex justify-content-between">
                            <div>
                                <p class="text-muted mb-1">Approved</p>
                                <h3 class="text-success"><?php echo $stats['approved']; ?></h3>
                            </div>
                            <i class="bi bi-check-circle fs-1 text-success"></i>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-card">
                        <div class="d-flex justify-content-between">
                            <div>
                                <p class="text-muted mb-1">Available Scholarships</p>
                                <h3><?php echo $stats['available']; ?></h3>
                            </div>
                            <i class="bi bi-award fs-1 text-danger"></i>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('sidebarToggle').addEventListener('click', function() {
            document.querySelector('.sidebar').classList.toggle('active');
        });
    </script>
</body>
</html>