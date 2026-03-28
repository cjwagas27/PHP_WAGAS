<?php
// reports.php
require_once 'config.php';
requireRole('admin');

$conn = getConnection();

$total_students = $conn->query("SELECT COUNT(*) FROM users WHERE role='student'")->fetchColumn();
$total_scholarships = $conn->query("SELECT COUNT(*) FROM scholarships")->fetchColumn();
$total_applications = $conn->query("SELECT COUNT(*) FROM applications")->fetchColumn();
$approved_applications = $conn->query("SELECT COUNT(*) FROM applications WHERE status='approved'")->fetchColumn();
$rejected_applications = $conn->query("SELECT COUNT(*) FROM applications WHERE status='rejected'")->fetchColumn();
$total_amount_awarded = $conn->query("SELECT COALESCE(SUM(s.amount), 0) FROM applications a JOIN scholarships s ON a.scholarship_id = s.id WHERE a.status='approved'")->fetchColumn();

$monthly_apps = $conn->query("
    SELECT DATE_FORMAT(application_date, '%Y-%m') as month, COUNT(*) as count,
           SUM(CASE WHEN status='approved' THEN 1 ELSE 0 END) as approved
    FROM applications 
    WHERE application_date >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
    GROUP BY DATE_FORMAT(application_date, '%Y-%m')
    ORDER BY month ASC
")->fetchAll();

$scholarship_breakdown = $conn->query("
    SELECT s.title, COUNT(a.id) as applications, 
           SUM(CASE WHEN a.status='approved' THEN 1 ELSE 0 END) as approved
    FROM scholarships s
    LEFT JOIN applications a ON s.id = a.scholarship_id
    GROUP BY s.id
    ORDER BY applications DESC LIMIT 10
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - <?php echo SCHOOL_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
        
        .report-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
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
            <p>Admin Panel</p>
        </div>
        <nav class="nav flex-column px-3">
            <a class="nav-link text-white" href="dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a>
            <a class="nav-link text-white" href="manage_scholarships.php"><i class="bi bi-book"></i> Manage Scholarships</a>
            <a class="nav-link text-white" href="manage_users.php"><i class="bi bi-people"></i> Manage Users</a>
            <a class="nav-link text-white" href="view_applications.php"><i class="bi bi-file-text"></i> View Applications</a>
            <a class="nav-link text-white active" href="reports.php"><i class="bi bi-graph-up"></i> Reports</a>
            <a class="nav-link text-white" href="logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a>
        </nav>
    </div>
    
    <div class="main-content">
        <h4 class="mb-4">Reports & Analytics</h4>
        
        <div class="row g-4 mb-4">
            <div class="col-md-3">
                <div class="report-card text-center">
                    <i class="bi bi-people fs-1 text-danger"></i>
                    <h3><?php echo $total_students; ?></h3>
                    <p>Total Students</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="report-card text-center">
                    <i class="bi bi-award fs-1 text-danger"></i>
                    <h3><?php echo $total_scholarships; ?></h3>
                    <p>Scholarships</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="report-card text-center">
                    <i class="bi bi-file-text fs-1 text-danger"></i>
                    <h3><?php echo $total_applications; ?></h3>
                    <p>Applications</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="report-card text-center">
                    <i class="bi bi-cash-stack fs-1 text-danger"></i>
                    <h3>₱<?php echo number_format($total_amount_awarded, 0); ?></h3>
                    <p>Total Awarded</p>
                </div>
            </div>
        </div>
        
        <div class="row g-4">
            <div class="col-md-8">
                <div class="report-card">
                    <h6>Monthly Applications Trend</h6>
                    <canvas id="trendChart" height="300"></canvas>
                </div>
            </div>
            <div class="col-md-4">
                <div class="report-card">
                    <h6>Application Status</h6>
                    <canvas id="statusChart" height="250"></canvas>
                </div>
            </div>
        </div>
        
        <div class="report-card mt-4">
            <h6>Top Scholarships by Applications</h6>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr><th>Scholarship</th><th>Applications</th><th>Approved</th><th>Success Rate</th>
                                            </thead>
                    <tbody>
                        <?php foreach($scholarship_breakdown as $s): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($s['title']); ?></td>
                            <td><?php echo $s['applications']; ?></td>
                            <td><?php echo $s['approved']; ?></td>
                            <td>
                                <?php $rate = $s['applications'] > 0 ? ($s['approved'] / $s['applications'] * 100) : 0; echo number_format($rate, 1) . '%'; ?>
                                <div class="progress mt-1" style="height:5px"><div class="progress-bar bg-danger" style="width:<?php echo $rate; ?>%"></div></div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const months = <?php echo json_encode(array_column($monthly_apps, 'month')); ?>;
        const counts = <?php echo json_encode(array_column($monthly_apps, 'count')); ?>;
        const approved = <?php echo json_encode(array_column($monthly_apps, 'approved')); ?>;
        
        new Chart(document.getElementById('trendChart'), {
            type: 'line',
            data: { 
                labels: months, 
                datasets: [
                    { label: 'Total Applications', data: counts, borderColor: '#8B0000', backgroundColor: 'rgba(139,0,0,0.1)', fill: true },
                    { label: 'Approved', data: approved, borderColor: '#28a745', backgroundColor: 'rgba(40,167,69,0.1)', fill: true }
                ]
            },
            options: { responsive: true, maintainAspectRatio: true }
        });
        
        new Chart(document.getElementById('statusChart'), {
            type: 'doughnut',
            data: { 
                labels: ['Approved', 'Rejected', 'Pending'], 
                datasets: [{ 
                    data: [<?php echo $approved_applications; ?>, <?php echo $rejected_applications; ?>, <?php echo $total_applications - $approved_applications - $rejected_applications; ?>], 
                    backgroundColor: ['#28a745', '#dc3545', '#ffc107'] 
                }]
            },
            options: { responsive: true, maintainAspectRatio: true }
        });
    </script>
</body>
</html>