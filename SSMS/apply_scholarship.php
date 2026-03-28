<?php
// apply_scholarship.php
require_once 'config.php';
requireRole('student');

$conn = getConnection();
$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Get user academic info
$stmt = $conn->prepare("SELECT * FROM academic_info WHERE user_id = ?");
$stmt->execute([$user_id]);
$academic = $stmt->fetch();

// Get available scholarships
$stmt = $conn->prepare("
    SELECT s.*, 
           (SELECT COUNT(*) FROM applications WHERE scholarship_id = s.id AND student_id = ?) as has_applied
    FROM scholarships s 
    WHERE s.status = 'open' AND s.deadline >= CURDATE()
    ORDER BY s.deadline ASC
");
$stmt->execute([$user_id]);
$scholarships = $stmt->fetchAll();

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $scholarship_id = $_POST['scholarship_id'];
    $gpa = $_POST['gpa'];
    $personal_statement = $_POST['personal_statement'];
    $financial_need = $_POST['financial_need'];
    $extracurricular = $_POST['extracurricular'];
    
    // Check if already applied
    $check = $conn->prepare("SELECT id FROM applications WHERE student_id = ? AND scholarship_id = ?");
    $check->execute([$user_id, $scholarship_id]);
    
    if($check->rowCount() == 0) {
        $transcript_file = '';
        $recommendation_file = '';
        
        if(isset($_FILES['academic_transcript']) && $_FILES['academic_transcript']['error'] == 0) {
            $upload = uploadFile($_FILES['academic_transcript'], 'transcripts');
            if($upload['success']) {
                $transcript_file = $upload['filename'];
            }
        }
        
        if(isset($_FILES['recommendation_letter']) && $_FILES['recommendation_letter']['error'] == 0) {
            $upload = uploadFile($_FILES['recommendation_letter'], 'recommendations');
            if($upload['success']) {
                $recommendation_file = $upload['filename'];
            }
        }
        
        $query = "INSERT INTO applications (student_id, scholarship_id, personal_statement, gpa, 
                  academic_transcript, recommendation_letter, financial_need, extracurricular) 
                  VALUES (:student_id, :scholarship_id, :personal_statement, :gpa, :transcript, 
                  :recommendation, :financial_need, :extracurricular)";
        $stmt = $conn->prepare($query);
        
        if($stmt->execute([
            ':student_id' => $user_id,
            ':scholarship_id' => $scholarship_id,
            ':personal_statement' => $personal_statement,
            ':gpa' => $gpa,
            ':transcript' => $transcript_file,
            ':recommendation' => $recommendation_file,
            ':financial_need' => $financial_need,
            ':extracurricular' => $extracurricular
        ])) {
            // Get scholarship title for notification
            $title_stmt = $conn->prepare("SELECT title FROM scholarships WHERE id = ?");
            $title_stmt->execute([$scholarship_id]);
            $scholarship = $title_stmt->fetch();
            
            generateNotification($user_id, 'Application Submitted', 
                "Your application for {$scholarship['title']} has been submitted successfully.");
            
            $success = "Application submitted successfully!";
        } else {
            $error = "Failed to submit application";
        }
    } else {
        $error = "You have already applied for this scholarship.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Apply Scholarship - <?php echo SCHOOL_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css" rel="stylesheet">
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
        
        .scholarship-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            cursor: pointer;
            transition: all 0.3s;
            border: 2px solid transparent;
        }
        
        .scholarship-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        .scholarship-card.selected {
            border-color: var(--scc-red);
            background: #fff5f5;
        }
        
        .application-form {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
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
            <a class="nav-link text-white active" href="apply_scholarship.php">
                <i class="bi bi-plus-circle"></i> Apply Scholarship
            </a>
            <a class="nav-link text-white" href="my_applications.php">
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
        <h4 class="mb-4">Apply for Scholarship</h4>
        
        <?php if($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <div class="row">
            <div class="col-md-6">
                <h5>Available Scholarships</h5>
                <?php foreach($scholarships as $scholarship): ?>
                <div class="scholarship-card" onclick="selectScholarship(<?php echo $scholarship['id']; ?>, '<?php echo addslashes($scholarship['title']); ?>')">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6><?php echo htmlspecialchars($scholarship['title']); ?></h6>
                            <p class="text-muted small">Deadline: <?php echo formatDate($scholarship['deadline']); ?></p>
                            <p><?php echo substr($scholarship['description'], 0, 100); ?>...</p>
                            <span class="badge bg-danger">₱<?php echo number_format($scholarship['amount'], 2); ?></span>
                        </div>
                        <i class="bi bi-chevron-right fs-4 text-danger"></i>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <div class="col-md-6">
                <div class="application-form" id="applicationForm" style="display: none;">
                    <h5 class="mb-3">Application Form</h5>
                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="scholarship_id" id="scholarship_id">
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold">Scholarship</label>
                            <p class="form-control-plaintext" id="selected_scholarship"></p>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold">GPA (0.00 - 4.00)</label>
                            <input type="number" class="form-control" name="gpa" step="0.01" min="0" max="4" value="<?php echo $academic['gpa']; ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold">Personal Statement</label>
                            <textarea class="form-control" name="personal_statement" rows="4" required 
                                      placeholder="Explain why you deserve this scholarship, your goals, and how it will help you..."></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold">Financial Need</label>
                            <textarea class="form-control" name="financial_need" rows="3" 
                                      placeholder="Describe your financial situation and why you need this scholarship..."></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold">Extracurricular Activities</label>
                            <textarea class="form-control" name="extracurricular" rows="3" 
                                      placeholder="List your extracurricular activities, leadership roles, and community service..."></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold">Academic Transcript (PDF)</label>
                            <input type="file" class="form-control" name="academic_transcript" accept=".pdf,.doc,.docx">
                            <small class="text-muted">Max size: 5MB</small>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold">Recommendation Letter (PDF)</label>
                            <input type="file" class="form-control" name="recommendation_letter" accept=".pdf,.doc,.docx">
                            <small class="text-muted">Max size: 5MB</small>
                        </div>
                        
                        <button type="submit" class="btn btn-danger w-100">
                            <i class="bi bi-send"></i> Submit Application
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function selectScholarship(id, title) {
            document.getElementById('scholarship_id').value = id;
            document.getElementById('selected_scholarship').innerHTML = title;
            document.getElementById('applicationForm').style.display = 'block';
            
            document.querySelectorAll('.scholarship-card').forEach(card => {
                card.classList.remove('selected');
            });
            event.currentTarget.classList.add('selected');
            
            document.getElementById('applicationForm').scrollIntoView({ behavior: 'smooth' });
        }
    </script>
</body>
</html>