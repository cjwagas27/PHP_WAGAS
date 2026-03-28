<?php
// view_application.php
require_once 'config.php';
requireLogin();

$conn = getConnection();
$id = isset($_GET['id']) ? $_GET['id'] : 0;

// Get application details
$stmt = $conn->prepare("
    SELECT a.*, u.full_name as student_name, u.email, u.mobile, u.student_id, u.first_name, u.last_name,
           u.address, u.city, u.province, u.birth_date, u.gender, u.civil_status,
           s.title as scholarship_title, s.amount, s.description, s.deadline, s.requirements,
           ac.school_name, ac.year_level, ac.course, ac.gpa as academic_gpa
    FROM applications a 
    JOIN users u ON a.student_id = u.id 
    JOIN scholarships s ON a.scholarship_id = s.id
    LEFT JOIN academic_info ac ON u.id = ac.user_id
    WHERE a.id = ?
");
$stmt->execute([$id]);
$app = $stmt->fetch();

if(!$app) {
    header("Location: dashboard.php");
    exit();
}

// Check permission
if($_SESSION['role'] != 'admin' && $_SESSION['role'] != 'reviewer' && $_SESSION['user_id'] != $app['student_id']) {
    header("Location: dashboard.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Application Details - <?php echo SCHOOL_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css" rel="stylesheet">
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
        
        .detail-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .section-title {
            border-left: 4px solid var(--scc-red);
            padding-left: 15px;
            margin-bottom: 20px;
            font-weight: 600;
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
            <?php if($_SESSION['role'] == 'admin'): ?>
                <a class="nav-link text-white" href="manage_scholarships.php">
                    <i class="bi bi-book"></i> Manage Scholarships
                </a>
                <a class="nav-link text-white" href="manage_users.php">
                    <i class="bi bi-people"></i> Manage Users
                </a>
                <a class="nav-link text-white" href="view_applications.php">
                    <i class="bi bi-file-text"></i> View Applications
                </a>
            <?php elseif($_SESSION['role'] == 'student'): ?>
                <a class="nav-link text-white" href="apply_scholarship.php">
                    <i class="bi bi-plus-circle"></i> Apply Scholarship
                </a>
                <a class="nav-link text-white" href="my_applications.php">
                    <i class="bi bi-files"></i> My Applications
                </a>
                <a class="nav-link text-white" href="profile.php">
                    <i class="bi bi-person"></i> My Profile
                </a>
            <?php endif; ?>
            <a class="nav-link text-white" href="logout.php">
                <i class="bi bi-box-arrow-right"></i> Logout
            </a>
        </nav>
    </div>
    
    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4>Application Details</h4>
            <a href="<?php echo $_SESSION['role'] == 'student' ? 'my_applications.php' : 'view_applications.php'; ?>" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Back
            </a>
        </div>
        
        <!-- Status Banner -->
        <div class="alert alert-<?php echo $app['status'] == 'approved' ? 'success' : ($app['status'] == 'rejected' ? 'danger' : 'warning'); ?> mb-4">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <strong>Application Status:</strong> <?php echo ucfirst($app['status']); ?>
                    <?php if($app['reviewer_notes']): ?>
                        <br><small>Reviewer Notes: <?php echo htmlspecialchars($app['reviewer_notes']); ?></small>
                    <?php endif; ?>
                </div>
                <?php if($app['status'] == 'approved'): ?>
                    <i class="bi bi-check-circle-fill fs-3"></i>
                <?php elseif($app['status'] == 'rejected'): ?>
                    <i class="bi bi-x-circle-fill fs-3"></i>
                <?php else: ?>
                    <i class="bi bi-clock-history fs-3"></i>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="row">
            <div class="col-md-6">
                <!-- Scholarship Information -->
                <div class="detail-card">
                    <h5 class="section-title">Scholarship Information</h5>
                    <table class="table table-sm">
                        <tr>
                            <td class="fw-bold" style="width: 40%;">Scholarship Title:</td>
                            <td><?php echo htmlspecialchars($app['scholarship_title']); ?></td>
                        </tr>
                        <tr>
                            <td class="fw-bold">Amount:</td>
                            <td>₱<?php echo number_format($app['amount'], 2); ?></td>
                        </tr>
                        <tr>
                            <td class="fw-bold">Deadline:</td>
                            <td><?php echo formatDate($app['deadline']); ?></td>
                        </tr>
                        <tr>
                            <td class="fw-bold">Description:</td>
                            <td><?php echo nl2br(htmlspecialchars($app['description'])); ?></td>
                        </tr>
                        <tr>
                            <td class="fw-bold">Requirements:</td>
                            <td><?php echo nl2br(htmlspecialchars($app['requirements'])); ?></td>
                        </tr>
                    </table>
                </div>
                
                <!-- Student Information -->
                <div class="detail-card">
                    <h5 class="section-title">Student Information</h5>
                    <table class="table table-sm">
                        <tr>
                            <td class="fw-bold" style="width: 40%;">Student ID:</td>
                            <td><?php echo $app['student_id']; ?></td>
                        </tr>
                        <tr>
                            <td class="fw-bold">Full Name:</td>
                            <td><?php echo htmlspecialchars($app['student_name']); ?></td>
                        </tr>
                        <tr>
                            <td class="fw-bold">Email:</td>
                            <td><?php echo htmlspecialchars($app['email']); ?></td>
                        </tr>
                        <tr>
                            <td class="fw-bold">Mobile:</td>
                            <td><?php echo htmlspecialchars($app['mobile']); ?></td>
                        </tr>
                        <tr>
                            <td class="fw-bold">Address:</td>
                            <td><?php echo htmlspecialchars($app['address'] . ', ' . $app['city'] . ', ' . $app['province']); ?></td>
                        </tr>
                        <tr>
                            <td class="fw-bold">Birth Date:</td>
                            <td><?php echo formatDate($app['birth_date']); ?></td>
                        </tr>
                        <tr>
                            <td class="fw-bold">Gender:</td>
                            <td><?php echo ucfirst($app['gender']); ?></td>
                        </tr>
                        <tr>
                            <td class="fw-bold">Civil Status:</td>
                            <td><?php echo ucfirst($app['civil_status']); ?></td>
                        </tr>
                    </table>
                </div>
            </div>
            
            <div class="col-md-6">
                <!-- Academic Information -->
                <div class="detail-card">
                    <h5 class="section-title">Academic Information</h5>
                    <table class="table table-sm">
                        <tr>
                            <td class="fw-bold" style="width: 40%;">School:</td>
                            <td><?php echo htmlspecialchars($app['school_name'] ?? 'N/A'); ?></td>
                        </tr>
                        <tr>
                            <td class="fw-bold">Year Level:</td>
                            <td><?php echo $app['year_level'] ?? 'N/A'; ?></td>
                        </tr>
                        <tr>
                            <td class="fw-bold">Course:</td>
                            <td><?php echo htmlspecialchars($app['course'] ?? 'N/A'); ?></td>
                        </tr>
                        <tr>
                            <td class="fw-bold">GPA:</td>
                            <td><?php echo $app['academic_gpa'] ?: $app['gpa'] ?: 'N/A'; ?></td>
                        </tr>
                    </table>
                </div>
                
                <!-- Application Details -->
                <div class="detail-card">
                    <h5 class="section-title">Application Details</h5>
                    <table class="table table-sm">
                        <tr>
                            <td class="fw-bold" style="width: 40%;">Application Date:</td>
                            <td><?php echo formatDate($app['application_date']); ?></td>
                        </tr>
                        <tr>
                            <td class="fw-bold">GPA (as entered):</td>
                            <td><?php echo $app['gpa'] ?: 'N/A'; ?></td>
                        </tr>
                        <tr>
                            <td class="fw-bold">Personal Statement:</td>
                            <td><?php echo nl2br(htmlspecialchars($app['personal_statement'] ?: 'Not provided')); ?></td>
                        </tr>
                        <?php if($app['financial_need']): ?>
                        <tr>
                            <td class="fw-bold">Financial Need:</td>
                            <td><?php echo nl2br(htmlspecialchars($app['financial_need'])); ?></td>
                        </tr>
                        <?php endif; ?>
                        <?php if($app['extracurricular']): ?>
                        <tr>
                            <td class="fw-bold">Extracurricular:</td>
                            <td><?php echo nl2br(htmlspecialchars($app['extracurricular'])); ?></td>
                        </tr>
                        <?php endif; ?>
                    </table>
                </div>
                
                <!-- Documents -->
                <div class="detail-card">
                    <h5 class="section-title">Submitted Documents</h5>
                    <?php if($app['academic_transcript']): ?>
                        <a href="uploads/<?php echo $app['academic_transcript']; ?>" target="_blank" class="btn btn-outline-danger btn-sm me-2">
                            <i class="bi bi-file-pdf"></i> Academic Transcript
                        </a>
                    <?php else: ?>
                        <span class="text-muted">No transcript uploaded</span><br>
                    <?php endif; ?>
                    
                    <?php if($app['recommendation_letter']): ?>
                        <a href="uploads/<?php echo $app['recommendation_letter']; ?>" target="_blank" class="btn btn-outline-danger btn-sm mt-2">
                            <i class="bi bi-file-pdf"></i> Recommendation Letter
                        </a>
                    <?php else: ?>
                        <span class="text-muted">No recommendation letter uploaded</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>