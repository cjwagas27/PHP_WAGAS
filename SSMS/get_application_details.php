<?php
// get_application_details.php
require_once 'config.php';
require_once 'auth.php';
require_once 'database.php';

$auth = new Auth();
$auth->requireLogin();

$db = new Database();
$conn = $db->getConnection();
$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

$id = isset($_GET['id']) ? $_GET['id'] : 0;

$query = "
    SELECT a.*, u.full_name as student_name, u.email, u.phone, u.address,
           s.title as scholarship_title, s.amount, s.deadline, s.description,
           s.requirements, s.eligibility_criteria
    FROM applications a 
    JOIN users u ON a.student_id = u.id 
    JOIN scholarships s ON a.scholarship_id = s.id 
    WHERE a.id = :id
";

$stmt = $conn->prepare($query);
$stmt->bindParam(':id', $id);
$stmt->execute();

if($stmt->rowCount() == 0) {
    echo "<div class='alert alert-danger'>Application not found.</div>";
    exit();
}

$app = $stmt->fetch(PDO::FETCH_ASSOC);

// Check permission
if($role != 'admin' && $role != 'reviewer' && $app['student_id'] != $user_id) {
    echo "<div class='alert alert-danger'>You don't have permission to view this application.</div>";
    exit();
}
?>
<div class="container-fluid">
    <div class="row">
        <div class="col-md-12">
            <h5 class="mb-3">Application #<?php echo $app['id']; ?></h5>
            
            <div class="row mb-4">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header bg-light">
                            <strong>Student Information</strong>
                        </div>
                        <div class="card-body">
                            <p><strong>Name:</strong> <?php echo htmlspecialchars($app['student_name']); ?></p>
                            <p><strong>Email:</strong> <?php echo htmlspecialchars($app['email']); ?></p>
                            <p><strong>Phone:</strong> <?php echo $app['phone'] ?: 'N/A'; ?></p>
                            <p><strong>Address:</strong> <?php echo $app['address'] ?: 'N/A'; ?></p>
                            <p><strong>GPA:</strong> <?php echo $app['gpa'] ?: 'N/A'; ?></p>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header bg-light">
                            <strong>Scholarship Information</strong>
                        </div>
                        <div class="card-body">
                            <p><strong>Title:</strong> <?php echo htmlspecialchars($app['scholarship_title']); ?></p>
                            <p><strong>Amount:</strong> $<?php echo number_format($app['amount'], 2); ?></p>
                            <p><strong>Deadline:</strong> <?php echo formatDate($app['deadline']); ?></p>
                            <p><strong>Status:</strong> <?php echo getStatusBadge($app['status']); ?></p>
                            <p><strong>Applied on:</strong> <?php echo formatDateTime($app['application_date']); ?></p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="card mb-4">
                <div class="card-header bg-light">
                    <strong>Personal Statement</strong>
                </div>
                <div class="card-body">
                    <?php echo nl2br(htmlspecialchars($app['personal_statement'])); ?>
                </div>
            </div>
            
            <?php if($app['reviewer_notes']): ?>
            <div class="card mb-4">
                <div class="card-header bg-light">
                    <strong>Reviewer Notes</strong>
                </div>
                <div class="card-body">
                    <?php echo nl2br(htmlspecialchars($app['reviewer_notes'])); ?>
                    <?php if($app['reviewed_by']): ?>
                        <br><small class="text-muted">Reviewed on: <?php echo formatDateTime($app['reviewed_at']); ?></small>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
            
            <div class="card mb-4">
                <div class="card-header bg-light">
                    <strong>Requirements & Eligibility</strong>
                </div>
                <div class="card-body">
                    <p><strong>Requirements:</strong></p>
                    <?php echo nl2br(htmlspecialchars($app['requirements'])); ?>
                    <hr>
                    <p><strong>Eligibility Criteria:</strong></p>
                    <?php echo nl2br(htmlspecialchars($app['eligibility_criteria'])); ?>
                </div>
            </div>
            
            <div class="row">
                <?php if($app['academic_transcript']): ?>
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-body text-center">
                            <i class="bi bi-file-pdf fs-1 text-danger"></i>
                            <p class="mt-2"><strong>Academic Transcript</strong></p>
                            <a href="uploads/<?php echo $app['academic_transcript']; ?>" target="_blank" class="btn btn-sm btn-primary">
                                <i class="bi bi-download"></i> Download
                            </a>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php if($app['recommendation_letter']): ?>
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-body text-center">
                            <i class="bi bi-file-pdf fs-1 text-danger"></i>
                            <p class="mt-2"><strong>Recommendation Letter</strong></p>
                            <a href="uploads/<?php echo $app['recommendation_letter']; ?>" target="_blank" class="btn btn-sm btn-primary">
                                <i class="bi bi-download"></i> Download
                            </a>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>